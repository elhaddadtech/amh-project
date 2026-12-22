<?php

namespace Tests\Feature;

use App\Services\SystemBackupService;
use Tests\TestCase;

class BackupEncryptionTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        if (SystemBackupService::sevenZipBinary() === null) {
            $this->markTestSkipped('7-Zip (7z.exe) introuvable sur ce poste.');
        }

        $this->root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'amh-enc-'.uniqid('', true);
        mkdir($this->root.DIRECTORY_SEPARATOR.'src', 0777, true);
    }

    protected function tearDown(): void
    {
        if (isset($this->root) && is_dir($this->root)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($iterator as $item) {
                $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
            }
            @rmdir($this->root);
        }

        parent::tearDown();
    }

    public function test_zip_complet_est_chiffre_aes256_et_protege_par_mot_de_passe(): void
    {
        $password = 'Test@Pass12345';
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'manifest.json', '{"app":"AMH"}');
        file_put_contents($this->root.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'dump.sql', 'SELECT 1;');

        $zip = $this->root.DIRECTORY_SEPARATOR.'backup.zip';
        SystemBackupService::createEncryptedZip($this->root.DIRECTORY_SEPARATOR.'src', $zip, $password);

        $this->assertFileExists($zip);

        $ok = SystemBackupService::testArchiveWith7Zip($zip, $password);
        $this->assertTrue($ok['ok'], $ok['error']);
        $names = array_column($ok['entries'], 'name');
        $this->assertContains('manifest.json', $names);
        $this->assertContains('dump.sql', $names);

        $wrong = SystemBackupService::testArchiveWith7Zip($zip, 'MauvaisMotDePasse');
        $this->assertFalse($wrong['ok']);

        $this->assertSame('{"app":"AMH"}', SystemBackupService::extractFileWith7Zip($zip, $password, 'manifest.json'));
        $this->assertNull(SystemBackupService::extractFileWith7Zip($zip, 'MauvaisMotDePasse', 'manifest.json'));
    }

    public function test_zip_base_seule_est_chiffre_aes256(): void
    {
        $password = 'Test@Pass12345';
        $dump = $this->root.DIRECTORY_SEPARATOR.'amh-db-2026-12-22_120000.sql';
        file_put_contents($dump, '-- dump');

        $zip = $this->root.DIRECTORY_SEPARATOR.'amh-db-2026-12-22_120000.sql.zip';
        SystemBackupService::createEncryptedZipFile($dump, $zip, $password, basename($dump));

        $this->assertFileExists($zip);
        $ok = SystemBackupService::testArchiveWith7Zip($zip, $password);
        $this->assertTrue($ok['ok'], $ok['error']);
        $this->assertSame([basename($dump)], array_column($ok['entries'], 'name'));
        $this->assertFalse(SystemBackupService::testArchiveWith7Zip($zip, 'MauvaisMotDePasse')['ok']);
    }
}
