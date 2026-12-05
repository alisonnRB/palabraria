<?php

return [
    'driver' => 'argon2id',
    // verify=false permite conferir os hashes bcrypt do sistema antigo, que são atualizados no login.
    'argon' => ['memory' => 65536, 'threads' => 1, 'time' => 4, 'verify' => false],
    'rehash_on_login' => true,
];
