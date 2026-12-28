<?php

namespace Mmerlijn\Filebox;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Mmerlijn\Filebox\Support\PathNormalizer;

class FileboxManager
{
    private string $root;

    public function __construct()
    {
        $this->root = PathNormalizer::relative((string) config('filebox.root', 'filebox'));
    }

    public function listing(string $path = ''): array
    {
        $relative = PathNormalizer::relative($path);
        $directory = $this->absolute($relative);
        $disk = $this->disk();
        $this->ensureRoot();

        if (!$disk->directoryExists($directory)) {
            throw new RuntimeException('Deze map bestaat niet (meer).');
        }

        $directories = array_map(fn (string $item) => [
            'name' => basename($item),
            'path' => $this->withinRoot($item),
        ], $disk->directories($directory));
        $files = array_map(fn (string $item) => [
            'name' => basename($item),
            'path' => $this->withinRoot($item),
            'size' => $disk->size($item),
            'modified' => $disk->lastModified($item),
        ], $disk->files($directory));

        usort($directories, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));
        usort($files, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));

        $breadcrumbs = [['name' => 'Bestanden', 'path' => '']];
        $crumbPath = '';

        foreach (array_filter(explode('/', $relative), fn (string $part) => $part !== '') as $part) {
            $crumbPath = $crumbPath === '' ? $part : $crumbPath.'/'.$part;
            $breadcrumbs[] = ['name' => $part, 'path' => $crumbPath];
        }

        return [
            'currentPath' => $relative,
            'parentPath' => $relative === '' || !str_contains($relative, '/')
                ? ''
                : substr($relative, 0, strrpos($relative, '/')),
            'breadcrumbs' => $breadcrumbs,
            'directories' => $directories,
            'files' => $files,
        ];
    }

    public function createDirectory(string $parent, string $name): string
    {
        $parent = PathNormalizer::relative($parent);
        $name = PathNormalizer::filename($name);

        if (str_contains($name, '/')) {
            throw new InvalidArgumentException('Gebruik een mapnaam zonder schuine strepen.');
        }

        $path = $this->join($parent, $name);
        $fullPath = $this->absolute($path);
        $this->ensureRoot();

        if (!$this->disk()->directoryExists($this->absolute($parent))) {
            throw new RuntimeException('Deze map bestaat niet (meer).');
        }

        if ($this->disk()->directoryExists($fullPath) || $this->disk()->fileExists($fullPath)) {
            throw new RuntimeException('Er bestaat al een bestand of map met deze naam.');
        }

        if (!$this->disk()->makeDirectory($fullPath)) {
            throw new RuntimeException('De map kon niet worden aangemaakt.');
        }

        return $path;
    }

    public function upload(string $directory, UploadedFile $file): array
    {
        $directory = PathNormalizer::relative($directory);
        $targetDirectory = $this->absolute($directory);
        $this->ensureRoot();

        if (!$this->disk()->directoryExists($targetDirectory)) {
            throw new RuntimeException('Deze map bestaat niet (meer).');
        }

        $filename = PathNormalizer::filename($file->getClientOriginalName());
        $filename = $this->availableFilename($targetDirectory, $filename);
        $stored = $this->disk()->putFileAs($targetDirectory, $file, $filename);

        if ($stored === false) {
            throw new RuntimeException('Het bestand kon niet worden opgeslagen.');
        }

        return [
            'name' => $filename,
            'path' => $this->withinRoot($stored),
            'size' => $this->disk()->size($stored),
        ];
    }

    public function openDownload(string $path): array
    {
        $path = PathNormalizer::relative($path);
        if ($path === '') {
            throw new InvalidArgumentException('Er is geen bestand gekozen.');
        }

        $fullPath = $this->absolute($path);
        $this->ensureRoot();
        $disk = $this->disk();

        if (!$disk->fileExists($fullPath)) {
            throw new RuntimeException('Dit bestand bestaat niet (meer).');
        }

        $stream = $disk->readStream($fullPath);
        if (!is_resource($stream)) {
            throw new RuntimeException('Het bestand kan nu niet worden geopend.');
        }

        return ['stream' => $stream, 'name' => basename($path)];
    }

    public function deleteFile(string $path): void
    {
        $path = PathNormalizer::relative($path);
        if ($path === '') {
            throw new InvalidArgumentException('Er is geen bestand gekozen.');
        }

        $fullPath = $this->absolute($path);
        $this->ensureRoot();
        if (!$this->disk()->fileExists($fullPath)) {
            throw new RuntimeException('Dit bestand bestaat niet (meer).');
        }

        if (!$this->disk()->delete($fullPath)) {
            throw new RuntimeException('Het bestand kon niet worden verwijderd.');
        }
    }

    public function deleteDirectory(string $path, bool $confirmed): void
    {
        $path = PathNormalizer::relative($path);
        if ($path === '' || !$confirmed) {
            throw new InvalidArgumentException('Bevestig het verwijderen van deze map.');
        }

        $fullPath = $this->absolute($path);
        $this->ensureRoot();
        $disk = $this->disk();

        if (!$disk->directoryExists($fullPath)) {
            throw new RuntimeException('Deze map bestaat niet (meer).');
        }

        if ($disk->files($fullPath) !== [] || $disk->directories($fullPath) !== []) {
            throw new RuntimeException('Verwijder eerst de bestanden en submappen uit deze map.');
        }

        if (!$disk->deleteDirectory($fullPath)) {
            throw new RuntimeException('De map kon niet worden verwijderd.');
        }
    }

    public function prune(?int $retentionDays = null, bool $dryRun = false): array
    {
        $this->ensureRoot();
        $days = $retentionDays ?? (int) config('filebox.retention_days', 100);
        if ($days < 0) {
            throw new InvalidArgumentException('Het aantal bewaาร์dagen mag niet negatief zijn.');
        }

        $disk = $this->disk();
        $cutoff = now()->subDays($days)->timestamp;
        $removed = [];

        foreach ($disk->allFiles($this->root) as $file) {
            if ($disk->lastModified($file) < $cutoff) {
                $removed[] = $this->withinRoot($file);
                if (!$dryRun && !$disk->delete($file)) {
                    throw new RuntimeException("Bestand kon niet worden verwijderd: {$file}");
                }
            }
        }

        return $removed;
    }

    private function availableFilename(string $directory, string $filename): string
    {
        $candidatePath = $this->join($directory, $filename);
        if (!$this->disk()->fileExists($candidatePath) && !$this->disk()->directoryExists($candidatePath)) {
            return $filename;
        }

        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $stem = $extension === '' ? $filename : substr($filename, 0, -(strlen($extension) + 1));

        for ($number = 2; ; $number++) {
            $candidate = $stem.' ('.$number.')'.($extension === '' ? '' : '.'.$extension);
            $candidatePath = $this->join($directory, $candidate);
            if (!$this->disk()->fileExists($candidatePath) && !$this->disk()->directoryExists($candidatePath)) {
                return $candidate;
            }
        }
    }

    private function ensureRoot(): void
    {
        if ($this->root !== '' && !$this->disk()->directoryExists($this->root)) {
            $this->disk()->makeDirectory($this->root);
        }
    }

    private function withinRoot(string $path): string
    {
        $prefix = $this->root === '' ? '' : $this->root.'/';
        if ($prefix !== '' && !str_starts_with($path, $prefix)) {
            throw new RuntimeException('Het opslagpad valt buiten de ingestelde map.');
        }

        return $prefix === '' ? PathNormalizer::relative($path) : PathNormalizer::relative(substr($path, strlen($prefix)));
    }

    private function absolute(string $relative): string
    {
        return $this->join($this->root, PathNormalizer::relative($relative));
    }

    private function join(string $base, string $path): string
    {
        return implode('/', array_filter([$base, $path], fn (string $part) => $part !== ''));
    }

    private function disk()
    {
        return Storage::disk(config('filebox.disk', 'local'));
    }
}
