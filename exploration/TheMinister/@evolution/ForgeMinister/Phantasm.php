<?php

/*
 * PHANTASM
 * Represents the documentation class for this domain.
 */

namespace Rune\ForgeMinister;

class Phantasm extends \Rune\Phantasm {

  public $origin = __DIR__;

  public $version = '0.5';
  
  public $main = 'ForgeMinister';

  public $note = 'Under forge: the protocoler — binds to the .echoes of a target runite, calls its casts and reads its souls; one way, never writing there.';

  public $mark = 'BETA';

  public $flow = false;

  public $link = [
  ];

  public $node = [
    [
      'type' => 'ether',
      'call' => 'FORGEMINISTER',
      'note' => 'Flag to indicate ForgeMinister is engraved.',
    ],
    [
      'type' => 'ether',
      'call' => 'FORGEMINISTER_TIMEOUT',
      'note' => 'How long a cast may run before ForgeMinister stops it (seconds).',
    ],
    [
      'type' => 'essence',
      'call' => 'FORGEMINISTER',
      'note' => 'Flag to indicate ForgeMinister is active.',
    ],
    [
      'type' => 'essence',
      'call' => 'FORGEMINISTER_ECHOES',
      'note' => 'The .echoes folder of the target runite (.echoes/<runite>/), set by ForgeMinister::echoes().',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister()',
      'note' => 'Main entity.',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister_echoes( String $path )',
      'note' => 'Binds ForgeMinister to a target runite by its .echoes folder (.echoes/<runite>/): the runite file, or false when there is none.',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister_runite()',
      'note' => 'The runite of the bound .echoes: .echoes/<runite>/ sits next to <runite>; false when it is not there.',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister_read( String $name )',
      'note' => 'Reads an item of the bound .echoes (<name>.json) under a shared lock, so a runite writing it at the same time is waited for; null when missing.',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister_soul( String $name = "" )',
      'note' => 'The souls of the target runite: all of them, or one by name (null when missing).',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister_casts()',
      'note' => 'The casts the target runite offers, from its rune.json (php <runite> rune --resonance writes it): a list, empty when unknown.',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister_cast( String $chain, Int $timeout = FORGEMINISTER_TIMEOUT )',
      'note' => 'Calls a cast of the target runite (one way: the message goes in as the cast chain, the answer is its output): [code, output, error, time, timeout].',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister_chain( String $chain )',
      'note' => 'Splits a cast chain into arguments, keeping quoted parts whole (--name="two words").',
    ],
    [
      'type' => 'entity',
      'call' => 'forgeminister_clean( String $output )',
      'note' => 'Takes the human parts off an output: colour codes, screen clears and the footer line (◇Version=…).',
    ],
    [
      'type' => 'manifest',
      'call' => 'echoes( String $path )',
      'note' => 'Binds to a target runite by its .echoes folder (.echoes/<runite>/): the runite file, or false.',
    ],
    [
      'type' => 'manifest',
      'call' => 'cast( String $chain, Int $timeout = FORGEMINISTER_TIMEOUT )',
      'note' => 'Calls a cast of the target runite and gives its answer: [code, output, error, time, timeout].',
    ],
    [
      'type' => 'manifest',
      'call' => 'soul( String $name = "" )',
      'note' => 'Reads the souls of the target runite: all, or one by name.',
    ],
    [
      'type' => 'manifest',
      'call' => 'item( String $name )',
      'note' => 'Reads an item of the target .echoes (cast, soul, rune, …) under a shared lock; null when missing.',
    ],
    [
      'type' => 'manifest',
      'call' => 'casts()',
      'note' => 'The casts the target runite offers (from its rune.json).',
    ],
  ];

}