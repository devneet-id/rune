<?php

/*
 * PHANTASM
 * Represents the documentation class for this domain.
 */

namespace Rune\Minister;

class Phantasm extends \Rune\Phantasm {

  public $origin = __DIR__;

  public $version = '1.0';
  
  public $main = 'Minister';

  public $note = 'The protocoler: plain PHP (or another runite) binds to the .echoes of a target runite, calls its casts and reads its souls — one way, never writing there.';

  public $flow = false;

  public $link = [
  ];

  public $node = [
    [
      'type' => 'ether',
      'call' => 'MINISTER',
      'note' => 'Flag to indicate Minister is engraved.',
    ],
    [
      'type' => 'ether',
      'call' => 'MINISTER_TIMEOUT',
      'note' => 'How long a cast may run before Minister stops it (seconds).',
    ],
    [
      'type' => 'essence',
      'call' => 'MINISTER',
      'note' => 'Flag to indicate Minister is active.',
    ],
    [
      'type' => 'essence',
      'call' => 'MINISTER_ECHOES',
      'note' => 'The .echoes folder of the target runite (.echoes/<runite>/), set by Minister::echoes().',
    ],
    [
      'type' => 'entity',
      'call' => 'minister()',
      'note' => 'Main entity.',
    ],
    [
      'type' => 'entity',
      'call' => 'minister_echoes( String $path )',
      'note' => 'Binds Minister to a target runite by its .echoes folder (.echoes/<runite>/): the runite file, or false when there is none.',
    ],
    [
      'type' => 'entity',
      'call' => 'minister_runite()',
      'note' => 'The runite of the bound .echoes: .echoes/<runite>/ sits next to <runite>; false when it is not there.',
    ],
    [
      'type' => 'entity',
      'call' => 'minister_read( String $name )',
      'note' => 'Reads an item of the bound .echoes (<name>.json) under a shared lock, so a runite writing it at the same time is waited for; null when missing.',
    ],
    [
      'type' => 'entity',
      'call' => 'minister_soul( String $name = "" )',
      'note' => 'The souls of the target runite: all of them, or one by name (null when missing).',
    ],
    [
      'type' => 'entity',
      'call' => 'minister_casts()',
      'note' => 'The casts the target runite offers, from its rune.json (php <runite> rune --resonance writes it): a list, empty when unknown.',
    ],
    [
      'type' => 'entity',
      'call' => 'minister_cast( String $chain, Int $timeout = MINISTER_TIMEOUT )',
      'note' => 'Calls a cast of the target runite (one way: the message goes in as the cast chain, the answer is its output): [code, output, error, time, timeout].',
    ],
    [
      'type' => 'entity',
      'call' => 'minister_chain( String $chain )',
      'note' => 'Splits a cast chain into arguments, keeping quoted parts whole (--name="two words").',
    ],
    [
      'type' => 'entity',
      'call' => 'minister_clean( String $output )',
      'note' => 'Takes the human parts off an output: colour codes, screen clears and the footer line (◇Version=…).',
    ],
    [
      'type' => 'manifest',
      'call' => 'echoes( String $path )',
      'note' => 'Binds to a target runite by its .echoes folder (.echoes/<runite>/): the runite file, or false.',
    ],
    [
      'type' => 'manifest',
      'call' => 'cast( String $chain, Int $timeout = MINISTER_TIMEOUT )',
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