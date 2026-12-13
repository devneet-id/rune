<?php

/*
 * MANIFEST
 * Represents the main static controller for this domain.
 */

namespace Rune\ForgeMinister;

class Manifest extends \Rune\Manifest {

  protected static $origin = __DIR__;

  #NOTE: Binds to a target runite by its .echoes folder (.echoes/<runite>/): the runite file, or false.
  public static function echoes( String $path ) {
    return forgeminister_echoes($path);
  }

  #NOTE: Calls a cast of the target runite and gives its answer: [code, output, error, time, timeout].
  public static function cast( String $chain, Int $timeout = FORGEMINISTER_TIMEOUT ) {
    return forgeminister_cast($chain, $timeout);
  }

  #NOTE: Reads the souls of the target runite: all, or one by name.
  public static function soul( String $name = '' ) {
    return forgeminister_soul($name);
  }

  #NOTE: Reads an item of the target .echoes (cast, soul, rune, …) under a shared lock; null when missing.
  public static function item( String $name ) {
    return forgeminister_read($name);
  }

  #NOTE: The casts the target runite offers (from its rune.json).
  public static function casts() {
    return forgeminister_casts();
  }

}
