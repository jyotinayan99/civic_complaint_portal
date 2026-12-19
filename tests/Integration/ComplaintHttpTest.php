<?php
declare(strict_types=1);

namespace CivicPortal\Tests\Integration;

use CivicPortal\Domain\Enums\Role;
use CivicPortal\Infrastructure\Database\ConnectionFactory;
use CivicPortal\Repositories\UserRepository;
use PHPUnit\Framework\TestCase;

final class ComplaintHttpTest extends TestCase
{
    private string $base;
    private string $cookie = '';
    private string $csrf = '';
    private array $headers = [];

    public function testUploadTransferAndRejectionRespectAssignmentAccess(): void
    {
        $root = dirname(__DIR__, 2);
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'civic-http-' . bin2hex(random_bytes(8));
        mkdir($dir);
        $database = $dir . DIRECTORY_SEPARATOR . 'test.sqlite';
        $pdo = ConnectionFactory::create($database);
        $pdo->exec(file_get_contents($root . '/database/schema.sql'));
        $users = new UserRepository($pdo);
        $hash = password_hash('test-password', PASSWORD_DEFAULT);
        foreach (['owner' => Role::Citizen, 'admin' => Role::Administrator, 'first' => Role::Engineer, 'second' => Role::Engineer] as $name => $role) {
            $ids[$name] = $users->create($name, $name . '@test.local', $hash, $role);
        }
        unset($users, $pdo);

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->base = 'http://' . $address;
        $server = proc_open(
            [PHP_BINARY, '-S', $address, '-t', 'public', 'public/index.php'],
            [2 => ['file', $dir . '/server.log', 'a']],
            $pipes,
            $root,
            array_merge(getenv(), ['DB_PATH' => $database, 'UPLOAD_PATH' => $dir, 'LOG_PATH' => $dir . '/app.log']),
        );
        try {
            for ($attempt = 0; $attempt < 100; $attempt++) {
                $probe = @stream_socket_client('tcp://' . $address, timeout: 0.1);
                if ($probe) {
                    fclose($probe);
                    break;
                }
                usleep(20000);
            }
            $this->login('owner');
            $this->upload('plain text', 400);
            $pdf = "%PDF-1.4\n%%EOF\n";
            $submitted = $this->upload($pdf, 200);
            self::assertSame(1, preg_match('/CC-\d{4}-[A-F0-9]{8}/', $submitted, $matches));
            $path = '/complaints/' . $matches[0];
            self::assertSame($pdf, $this->request('/attachments/1'));
            self::assertContains('Content-Type: application/pdf', $this->headers);

            $this->login('admin');
            $this->request("$path/assign", 303, ['engineer_id' => $ids['first']]);
            $account = '/admin/users/' . $ids['first'];
            self::assertStringContainsString('transfer outstanding', $this->request("$account/activate", 422, []));
            self::assertStringContainsString('transfer outstanding', $this->request("$account/role", 422, ['role' => 'Citizen']));
            $this->login('first');
            $this->request("$path/transition", 303, ['status' => 'In Progress', 'comment' => 'Starting']);
            self::assertSame($pdf, $this->request('/attachments/1'));
            $this->login('admin');
            $this->request("$path/assign", 303, ['engineer_id' => $ids['second']]);
            $this->login('first');
            $this->assertAccessEnded($path);

            $this->login('second');
            self::assertStringContainsString('href="' . $path . '"', $this->request('/notifications'));
            $this->request("$path/transition", 303, ['status' => 'Rejected', 'comment' => 'Duplicate']);
            self::assertContains('Location: /complaints', $this->headers);
            self::assertStringContainsString('Complaint rejected successfully.', $this->request('/complaints'));
            $this->assertAccessEnded($path);
            $this->login('owner');
            self::assertStringContainsString('Rejected', $this->request($path));
            self::assertSame($pdf, $this->request('/attachments/1'));
        } finally {
            proc_terminate($server);
            proc_close($server);
            foreach (glob($dir . '/*') as $file) {
                unlink($file);
            }
            rmdir($dir);
        }
    }

    private function assertAccessEnded(string $path): void
    {
        $this->request($path, 403);
        $this->request('/attachments/1', 403);
        $notifications = $this->request('/notifications');
        self::assertStringContainsString(basename($path), $notifications);
        self::assertStringNotContainsString('href="' . $path . '"', $notifications);
    }

    private function login(string $name): void
    {
        $this->cookie = '';
        $this->request('/login');
        $this->request('/login', 303, ['email' => $name . '@test.local', 'password' => 'test-password']);
        $this->request('/dashboard');
    }

    private function upload(string $bytes, int $status): string
    {
        $fields = [
            '_csrf' => $this->csrf,
            'title' => 'Broken pavement',
            'description' => 'The pavement outside the library is cracked.',
            'category' => 'Roads',
            'location' => 'Main Street',
        ];
        $body = '';
        foreach ($fields as $name => $value) {
            $body .= "--portal\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
        }
        $body .= "--portal\r\nContent-Disposition: form-data; name=\"attachment\"; filename=\"report.pdf\"\r\n"
            . "Content-Type: application/pdf\r\n\r\n$bytes\r\n--portal--\r\n";
        return $this->request('/complaints/new', $status, $body);
    }

    private function request(string $path, int $status = 200, array|string|null $post = null): string
    {
        $headers = $this->cookie === '' ? [] : ['Cookie: ' . $this->cookie];
        if ($post !== null) {
            $headers[] = is_array($post)
                ? 'Content-Type: application/x-www-form-urlencoded'
                : 'Content-Type: multipart/form-data; boundary=portal';
        }
        $context = stream_context_create(['http' => [
            'method' => $post === null ? 'GET' : 'POST',
            'header' => $headers,
            'content' => is_array($post) ? http_build_query(['_csrf' => $this->csrf] + $post) : ($post ?? ''),
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 5,
        ]]);
        $body = file_get_contents($this->base . $path, false, $context);
        self::assertIsString($body);
        $this->headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : $http_response_header;
        self::assertStringContainsString(" $status ", $this->headers[0], $path);
        foreach ($this->headers as $header) {
            if (preg_match('/^Set-Cookie: (civic_portal=[^;]+)/i', $header, $matches)) {
                $this->cookie = $matches[1];
            }
        }
        if (preg_match('/name="_csrf" value="([^"]+)"/', $body, $matches)) {
            $this->csrf = $matches[1];
        }
        return $body;
    }
}
