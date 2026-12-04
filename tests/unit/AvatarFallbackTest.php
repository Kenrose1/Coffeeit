<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Avatar rendering guard: a stored name that no longer has a file behind it
 * must fall back to the initial instead of rendering a broken image.
 *
 * @internal
 */
final class AvatarFallbackTest extends CIUnitTestCase
{
    private const DIR = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'avatars' . DIRECTORY_SEPARATOR;

    protected function setUp(): void
    {
        parent::setUp();
        helper('catalog');
    }

    public function testMissingNamesAreRejected(): void
    {
        $this->assertFalse(avatarFileExists(null));
        $this->assertFalse(avatarFileExists(''));
        $this->assertFalse(avatarFileExists('..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'app.php'));
        $this->assertFalse(avatarFileExists('avatar_1_' . str_repeat('a', 32) . '.jpg'));
    }

    public function testRealFileIsAccepted(): void
    {
        $name = 'avatar_999999_' . str_repeat('b', 32) . '.png';
        $path = self::DIR . $name;

        if (! is_dir(self::DIR)) {
            mkdir(self::DIR, 0775, true);
        }
        file_put_contents($path, 'test');

        try {
            $this->assertTrue(avatarFileExists($name));
        } finally {
            @unlink($path);
        }
    }
}
