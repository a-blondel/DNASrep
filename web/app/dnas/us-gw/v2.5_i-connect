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

  function encrypt3n($data, $offset, $length, $des_key1, $des_key2, $des_key3, $xor_seed) {
    $key = $xor_seed;

    for($i=0; $i<$length; $i=$i+8) {
      $dat = substr($data, $offset+$i, 8);
      for($t=0; $t<8; $t++) {
        $dat[$t] = $dat[$t] ^ $key[$t];
      }

      $enc = substr(base64_decode(openssl_encrypt($dat, "des-ecb", $des_key1)), 0, 8);
      $enc = openssl_decrypt($enc, "des-ecb", $des_key2, OPENSSL_RAW_DATA|OPENSSL_ZERO_PADDING);
      $enc = substr(base64_decode(openssl_encrypt($enc, "des-ecb", $des_key3)), 0, 8);

      for($t=0; $t<8; $t++) {
        $data[$offset+$i+$t] = $enc[$t];
      }
      $key = $enc;
    }

    return($data);
  }


  // get the body of the initial packet
  $packet  = file_get_contents('php://input');
  $gameID  = substr($packet, 0x2c, 8);
  $qrytype = substr($packet, 0, 4);
  $fname   = bin2hex($gameID)."_".bin2hex($qrytype);
  
  // step 0 - create the checksums and keys for the answer packet
  $chksum1  = sha1(substr($packet, 0x34, 0x100));
  $chksum2  = sha1(substr($packet, 0x48,  0xec));
  $fullkey  = substr($chksum2, 0, 0x14*2) . substr($chksum1, 0, 0x0c*2);
  $des_key1 = pack("H*", substr($fullkey,    0, 0x10));
  $des_key2 = pack("H*", substr($fullkey, 0x10, 0x10));
  $des_key3 = pack("H*", substr($fullkey, 0x20, 0x10));
  $xor_seed = pack("H*", substr($fullkey, 0x30, 0x10));  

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
      if(($reply = @file_get_contents('./packets/'.$oname)) !== false && strlen($reply) >= 0x148) {
        $reply[1] = "\x10";
        error_log("dnas: install query \"".$fname."\": answering with ".$oname." as an install reply");
        break;
      }
      $reply = false;
    }
  }

  // step 1 - prepare the answer
  if($packet = $reply) {
    // step 2 - encrypt with keyset from query packet
    $packet = encrypt3n($packet, 0xc8, 0x20, $des_key1, $des_key2, $des_key3, $xor_seed);

    // step 3 - encrypt with envelope keyset
    $packet = encrypt3n($packet, 0x28, 0x120, pack("H*", "eb711416cb0ab016"), pack("H*", "ae190174b5ce6339"), pack("H*", "7b01b91880145e34"), pack("H*", "c510a6400a9b022f"));
  }
  // step 4 - no capture for this title: force-success fallback or error.raw
  else if(getenv('FORCE_SUCCESS') !== 'off' && strlen($gameID) == 8 && strlen($qrytype) == 4 && ($packet = file_get_contents('./success.raw')) !== false && strlen($packet) > 1) {
    // relabel byte 1 (DNAS operation) to match the query: 0x18 normal, 0x10 install, 0x22 PSBBN...
    $packet[1] = $qrytype[1];
    error_log("dnas: force-success: no capture \"".$fname."\" - answering with success.raw");
  }
  else {
    $packet = file_get_contents('./error.raw');
  }
  
  // send the answer
  header("HTTP/1.0 200 OK");
  header("Content-Type: image/gif");
  header("Content-Length: ".strlen($packet));
  echo $packet;
?>