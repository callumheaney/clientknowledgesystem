<?php

namespace Tests\Unit;

use App\Support\PassportKeys;
use Tests\TestCase;

class PassportKeysTest extends TestCase
{
    public function test_generated_keys_round_trip_through_a_single_line_env_value(): void
    {
        $keys = PassportKeys::generate();
        $envValue = trim(PassportKeys::toEnvValue($keys['private']), '"');

        $this->assertStringNotContainsString("\n", $envValue);
        $this->assertNotFalse(openssl_pkey_get_private(str_replace('\\n', "\n", $envValue)));
    }

    public function test_it_repairs_keys_whose_line_breaks_were_lost_when_pasted(): void
    {
        $keys = PassportKeys::generate();

        foreach ([
            str_replace("\n", ' ', $keys['private']),           // newlines became spaces
            str_replace("\n", '', $keys['private']),            // newlines removed
            '"'.str_replace("\n", '\\n', $keys['private']).'"', // quoted with literal \n
        ] as $mangled) {
            $this->assertNotFalse(openssl_pkey_get_private(PassportKeys::normalize($mangled)));
        }
    }

    public function test_status_reports_missing_unreadable_and_mismatched_keys(): void
    {
        $a = PassportKeys::generate();
        $b = PassportKeys::generate();

        config(['passport.private_key' => $a['private'], 'passport.public_key' => $a['public']]);
        $this->assertTrue(PassportKeys::status()['ok']);

        config(['passport.public_key' => $b['public']]);
        $this->assertStringContainsString('matching pair', PassportKeys::status()['message']);

        config(['passport.private_key' => 'not a key', 'passport.public_key' => $a['public']]);
        $this->assertStringContainsString("can't be read", PassportKeys::status()['message']);
    }
}
