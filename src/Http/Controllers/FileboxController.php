<?php

namespace Mmerlijn\Filebox\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Mmerlijn\Filebox\FileboxManager;
use RuntimeException;

class FileboxController
{
    public function __construct(private FileboxManager $filebox)
    {
    }

    public function index(Request $request, ?string $path = null)
    {
        $this->authorizeAccess();

        try {
            $listing = $this->filebox->listing($path ?? '');
        } catch (InvalidArgumentException|RuntimeException $exception) {
            throw ValidationException::withMessages(['path' => $exception->getMessage()]);
        }

        foreach ($listing['directories'] as &$directory) {
            $directory['url'] = $this->browseUrl($directory['path']);
            $directory['deleteUrl'] = route('filebox.delete-directory', ['path' => $directory['path']]);
        }
        unset($directory);

        foreach ($listing['files'] as &$file) {
            $file['downloadUrl'] = route('filebox.download', ['path' => $file['path']]);
            $file['deleteUrl'] = route('filebox.delete-file', ['path' => $file['path']]);
        }
        unset($file);

        $listing['breadcrumbs'] = array_map(fn (array $crumb) => [
            ...$crumb,
            'url' => $this->browseUrl($crumb['path']),
        ], $listing['breadcrumbs']);
        $listing['actions'] = [
            'createDirectory' => route('filebox.create-directory'),
            'upload' => route('filebox.upload'),
        ];
        $listing['maxUploadSize'] = $this->maximumUploadSize();

        if (config('filebox.response_mode', 'inertia') === 'json') {
            return response()->json($listing);
        }

        if (!class_exists(\Inertia\Inertia::class)) {
            throw new RuntimeException('Installeer inertiajs/inertia-laravel of stel filebox.response_mode in op json.');
        }

        $listing['flash'] = ['success' => session('success')];

        return \Inertia\Inertia::render('Filebox/Index', $listing);
    }

    public function createDirectory(Request $request)
    {
        $this->authorizeAccess();
        $data = $request->validate([
            'path' => ['nullable', 'string'],
            'name' => ['required', 'string', 'max:240'],
        ]);

        try {
            $path = $this->filebox->createDirectory($data['path'] ?? '', $data['name']);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            throw ValidationException::withMessages(['name' => $exception->getMessage()]);
        }

        return $this->complete('De map is aangemaakt.', ['path' => $path], 201);
    }

    public function upload(Request $request)
    {
        $this->authorizeAccess();
        $data = $request->validate([
            'path' => ['nullable', 'string'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file'],
        ], [
            'files.required' => 'Kies eerst een of meer bestanden.',
            'files.min' => 'Kies eerst een of meer bestanden.',
            'files.*.file' => 'Een geselecteerd bestand kan niet worden gelezen.',
        ]);

        $uploaded = [];
        try {
            foreach ($data['files'] as $file) {
                $uploaded[] = $this->filebox->upload($data['path'] ?? '', $file);
            }
        } catch (InvalidArgumentException|RuntimeException $exception) {
            throw ValidationException::withMessages(['files' => $exception->getMessage()]);
        }

        return $this->complete('De bestanden zijn geüpload.', ['files' => $uploaded], 201);
    }

    public function download(string $path)
    {
        $this->authorizeAccess();
        try {
            $download = $this->filebox->openDownload($path);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        return response()->streamDownload(function () use ($download) {
            try {
                fpassthru($download['stream']);
            } finally {
                fclose($download['stream']);
            }
        }, $download['name']);
    }

    public function deleteFile(string $path)
    {
        $this->authorizeAccess();
        try {
            $this->filebox->deleteFile($path);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        return $this->complete('Het bestand is verwijderd.');
    }

    public function deleteDirectory(Request $request, string $path)
    {
        $this->authorizeAccess();
        $data = $request->validate(['confirmed' => ['required', 'accepted']]);

        try {
            $this->filebox->deleteDirectory($path, (bool) $data['confirmed']);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            throw ValidationException::withMessages(['directory' => $exception->getMessage()]);
        }

        return $this->complete('De map is verwijderd.');
    }

    private function authorizeAccess(): void
    {
        Gate::authorize((string) config('filebox.gate', 'filebox.access'));
    }

    private function browseUrl(string $path): string
    {
        return $path === '' ? route('filebox.index') : route('filebox.browse', ['path' => $path]);
    }

    private function maximumUploadSize(): string
    {
        $limits = array_filter([
            $this->iniSizeInBytes(ini_get('upload_max_filesize')),
            $this->iniSizeInBytes(ini_get('post_max_size')),
        ], fn (?int $bytes) => $bytes !== null);

        if ($limits === []) {
            return 'geen limiet ingesteld';
        }

        $bytes = min($limits);

        foreach (['GB' => 1024 ** 3, 'MB' => 1024 ** 2, 'KB' => 1024] as $unit => $factor) {
            if ($bytes >= $factor) {
                $size = $bytes / $factor;
                $precision = $size === floor($size) ? 0 : 1;

                return number_format($size, $precision, ',', '.').' '.$unit;
            }
        }

        return $bytes.' bytes';
    }

    private function iniSizeInBytes(string|false $value): ?int
    {
        $value = trim((string) $value);
        $size = (float) $value;

        if ($value === '' || $size <= 0) {
            return null;
        }

        $multiplier = match (strtolower(substr($value, -1))) {
            'k' => 1024,
            'm' => 1024 ** 2,
            'g' => 1024 ** 3,
            default => 1,
        };

        return (int) ($size * $multiplier);
    }

    private function complete(string $message, array $data = [], int $status = 200)
    {
        if (config('filebox.response_mode', 'inertia') === 'json') {
            return response()->json(['message' => $message] + $data, $status);
        }

        return back()->with('success', $message);
    }
}
