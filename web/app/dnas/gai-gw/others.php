<?php
/*
    DNASrep - DNAS replacement server
    Copyright (C) 2016  the_fog@1337.rip
              (C) 2019  no23@deathless.net

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU Affero General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU Affero General Public License for more details.

    You should have received a copy of the GNU Affero General Public License
    along with this program.  If not, see <http://www.gnu.org/licenses/>.
*/

  // get the body of the initial packet
  $packet  = file_get_contents('php://input');
  $gameID  = substr($packet, 0x1b, 8);
  $qrytype = substr($packet, 0, 4);
  $fname   = bin2hex($gameID)."_".bin2hex($qrytype);
  
  // install query (byte 1 = 0x10, sent before a title saves DNAS-encrypted data
  // such as a downloaded patch) without a capture of its own: a real install
  // reply is the normal reply with byte 1 set to 0x10, so answer with the
  // title's normal (0x18) capture, or failing that its unique-ID (0x08) one,
  // relabelled as an install reply (ported from dnasrep-go)
  $reply = file_get_contents('./packets/'.$fname);
  if($reply === false && strlen($gameID) == 8 && strlen($qrytype) == 4 && $qrytype[1] == "\x10") {
    foreach(array("\x18", "\x08") as $op) {
      $other = $qrytype;
      $other[1] = $op;
      $oname = bin2hex($gameID)."_".bin2hex($other);
      if(($reply = @file_get_contents('./packets/'.$oname)) !== false && strlen($reply) >= 2) {
        $reply[1] = "\x10";
        error_log("dnas: install query \"".$fname."\": answering with ".$oname." as an install reply");
        break;
      }
      $reply = false;
    }
  }

  // get the answer for replaying
  if(!($packet = $reply)) {
    // no capture for this title: force-success fallback or error.raw
    if(getenv('FORCE_SUCCESS') !== 'off' && strlen($gameID) == 8 && strlen($qrytype) == 4 && ($packet = file_get_contents('./success.raw')) !== false && strlen($packet) > 1) {
      // relabel byte 1 (DNAS operation) to match the query: 0x18 normal, 0x10 install, 0x22 PSBBN...
      $packet[1] = $qrytype[1];
      error_log("dnas: force-success: no capture \"".$fname."\" - answering with success.raw");
    }
    else {
      $packet = file_get_contents('./error.raw');
    }
  }
  
  // send the answer
  header("HTTP/1.0 200 OK");
  header("Content-Type: image/gif");
  header("Content-Length: ".strlen($packet));
  echo $packet;
?>