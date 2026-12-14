<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SystemConfigController extends Controller
{
    public function index()
    {
        $configs = [
            'smtp_host' => setting('smtp.host', ''),
            'smtp_port' => setting('smtp.port', '587'),
            'smtp_username' => setting('smtp.username', ''),
            'smtp_password' => setting('smtp.password', ''),
            'smtp_encryption' => setting('smtp.encryption', 'tls'),
            'smtp_from_address' => setting('smtp.from_address', ''),
            'smtp_from_name' => setting('smtp.from_name', config('app.name')),
            
            'wasabi_key' => setting('wasabi.key', ''),
            'wasabi_secret' => setting('wasabi.secret', ''),
            'wasabi_region' => setting('wasabi.region', 'us-east-1'),
            'wasabi_bucket' => setting('wasabi.bucket', ''),
            'wasabi_endpoint' => setting('wasabi.endpoint', 'https://s3.wasabisys.com'),

            's3_key' => setting('s3.key', ''),
            's3_secret' => setting('s3.secret', ''),
            's3_region' => setting('s3.region', 'us-east-1'),
            's3_bucket' => setting('s3.bucket', ''),

            'max_upload_size' => setting('general.max_upload_size', '1024'), // in MB, default 1GB
        ];

        return view('admin.system-configs.index', compact('configs'));
    }

    public function update(Request $request)
    {
        $allowedKeys = [
            'wasabi_key',
            'wasabi_secret',
            'wasabi_bucket',
            'wasabi_region',
            'wasabi_endpoint',
            's3_key',
            's3_secret',
            's3_bucket',
            's3_region',
            'smtp_host',
            'smtp_port',
            'smtp_username',
            'smtp_password',
            'smtp_encryption',
            'smtp_from_address',
            'smtp_from_name',
            'max_upload_size',
            'general_max_upload_size',
            'notification_enabled',
            'notification_email',
        ];

        $data = $request->only($allowedKeys);

        $validated = $request->validate([
            'wasabi_endpoint' => ['nullable', 'url', 'max:255'],
            'wasabi_region' => ['nullable', 'string', 'max:64'],
            'wasabi_bucket' => ['nullable', 'string', 'max:128'],
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'between:1,65535'],
            'smtp_from_address' => ['nullable', 'email', 'max:255'],
            'max_upload_size' => ['nullable', 'integer', 'between:1,5120'],
            'general_max_upload_size' => ['nullable', 'integer', 'between:1,5120'],
            'notification_email' => ['nullable', 'email', 'max:255'],
        ]);

        if (! empty($validated['wasabi_endpoint']) && ! \App\Support\SecurityHelper::isSafePublicUrl($validated['wasabi_endpoint'])) {
            return redirect()->back()->withErrors(['wasabi_endpoint' => 'Invalid or disallowed Wasabi endpoint URL.']);
        }

        foreach ($data as $key => $value) {
            if ($key === 'max_upload_size') {
                $dbKey = 'general.max_upload_size';
            } else {
                $dbKey = str_replace('_', '.', $key);
            }

            $group = explode('.', $dbKey)[0];
            BackupSetting::set($dbKey, $value, $group);
        }

        return redirect()->back()->with('success', 'Configurations updated successfully.');
    }

    public function testSmtp(Request $request)
    {
        $request->validate([
            'host' => 'required',
            'port' => 'required|numeric',
            'username' => 'nullable',
            'password' => 'nullable',
            'encryption' => 'nullable',
            'from_address' => 'required|email',
        ]);

        try {
            // Apply config dynamically for this run
            config([
                'mail.mailers.smtp.host' => $request->host,
                'mail.mailers.smtp.port' => $request->port,
                'mail.mailers.smtp.username' => $request->username,
                'mail.mailers.smtp.password' => $request->password,
                'mail.mailers.smtp.encryption' => $request->encryption,
                'mail.mailers.smtp.scheme' => $request->encryption,
                'mail.from.address' => $request->from_address,
                'mail.from.name' => $request->from_name ?? config('app.name'),
                'mail.default' => 'smtp',
            ]);

            // Try sending a test email
            Mail::mailer('smtp')->raw('This is a test email verifying your LMS system email configurations.', function ($message) use ($request) {
                $message->to($request->from_address)
                        ->subject('LMS SMTP Connection Test');
            });

            return response()->json([
                'success' => true,
                'message' => 'Connection test successful! A test email has been sent to ' . $request->from_address,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('SMTP connection test failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'SMTP connection test failed. Please check your mail server settings.',
            ], 500);
        }
    }

    public function testWasabi(Request $request)
    {
        $request->validate([
            'key' => 'required|string|max:255',
            'secret' => 'required|string|max:255',
            'region' => 'required|string|max:64',
            'bucket' => 'required|string|max:128',
            'endpoint' => 'required|url|max:255',
        ]);

        if (! \App\Support\SecurityHelper::isSafePublicUrl($request->endpoint)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or disallowed Wasabi endpoint URL.',
            ], 422);
        }

        try {
            // Apply Wasabi config dynamically
            config([
                'filesystems.disks.wasabi_test' => [
                    'driver' => 's3',
                    'key' => $request->key,
                    'secret' => $request->secret,
                    'region' => $request->region,
                    'bucket' => $request->bucket,
                    'endpoint' => $request->endpoint,
                    'use_path_style_endpoint' => true,
                    'http' => [
                        'verify' => true,
                    ],
                ]
            ]);

            $disk = Storage::disk('wasabi_test');
            $testFilename = 'connection_test_' . time() . '.txt';

            // 1. Write file
            $disk->put($testFilename, 'Wasabi connection test successful.');

            // 2. Read file
            $content = $disk->get($testFilename);

            // 3. Delete file
            $disk->delete($testFilename);

            if ($content === 'Wasabi connection test successful.') {
                return response()->json([
                    'success' => true,
                    'message' => 'Connection test successful! Managed to write, read, and delete a test file in the bucket.',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Test file read content mismatched.',
            ], 500);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Wasabi connection test failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Wasabi connection test failed. Please verify your bucket settings and credentials.',
            ], 500);
        }
    }

    public function testS3(Request $request)
    {
        $request->validate([
            'key' => 'required',
            'secret' => 'required',
            'region' => 'required',
            'bucket' => 'required',
        ]);

        try {
            // Apply S3 config dynamically
            config([
                'filesystems.disks.s3_test' => [
                    'driver' => 's3',
                    'key' => $request->key,
                    'secret' => $request->secret,
                    'region' => $request->region,
                    'bucket' => $request->bucket,
                ]
            ]);

            $disk = Storage::disk('s3_test');
            $testFilename = 'connection_test_' . time() . '.txt';

            // 1. Write file
            $disk->put($testFilename, 'S3 connection test successful.');

            // 2. Read file
            $content = $disk->get($testFilename);

            // 3. Delete file
            $disk->delete($testFilename);

            if ($content === 'S3 connection test successful.') {
                return response()->json([
                    'success' => true,
                    'message' => 'Connection test successful! Managed to write, read, and delete a test file in the bucket.',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Test file read content mismatched.',
            ], 500);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('S3 connection test failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'S3 connection test failed. Please verify your bucket settings and credentials.',
            ], 500);
        }
    }
}
