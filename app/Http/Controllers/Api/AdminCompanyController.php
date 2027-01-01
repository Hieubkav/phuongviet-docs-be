<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Company;
use App\Models\Menu;
use App\Support\StorageCleanup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminCompanyController extends Controller
{
    public function index(): JsonResponse
    {
        $companies = Company::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Company $c) => $c->toApiArray())
            ->values();

        return response()->json(['companies' => $companies]);
    }

    public function show(string $id): JsonResponse
    {
        $company = Company::query()->find($id);
        if (! $company) {
            return response()->json(['error' => 'Không tìm thấy công ty.'], 404);
        }

        return response()->json(['company' => $company->toApiArray()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'logo' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', Rule::in(['active', 'hidden'])],
            'order' => ['nullable', 'integer'],
        ]);

        $slug = Str::slug($validated['slug'] ?? $validated['name']);
        if ($slug === '') {
            $slug = 'company-'.Str::lower(Str::random(6));
        }

        $id = ! empty($validated['id']) ? trim($validated['id']) : $slug;

        if (Company::query()->where('slug', $slug)->where('id', '!=', $id)->exists()) {
            return response()->json(['error' => 'Slug đã tồn tại.'], 422);
        }

        $company = DB::transaction(function () use ($id, $slug, $validated): Company {
            $company = Company::query()->updateOrCreate(
                ['id' => $id],
                [
                    'slug' => $slug,
                    'name' => trim($validated['name']),
                    'description' => $validated['description'] ?? '',
                    'logo' => $validated['logo'] ?? null,
                    'status' => $validated['status'] ?? 'active',
                    'sort_order' => (int) ($validated['order'] ?? 0),
                ],
            );

            Menu::query()->firstOrCreate(
                ['company_id' => $company->id],
                ['items' => Menu::defaultItems($company->id)],
            );

            return $company;
        });

        return response()->json(['company' => $company->toApiArray()], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $company = Company::query()->find($id);
        if (! $company) {
            return response()->json(['error' => 'Không tìm thấy công ty.'], 404);
        }

        $validated = $request->validate([
            'slug' => ['sometimes', 'required', 'string', 'max:150'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'logo' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', Rule::in(['active', 'hidden'])],
            'order' => ['nullable', 'integer'],
        ]);

        if (array_key_exists('slug', $validated)) {
            $slug = Str::slug($validated['slug']);
            if ($slug === '') {
                return response()->json(['error' => 'Slug không hợp lệ.'], 422);
            }
            if (Company::query()->where('slug', $slug)->where('id', '!=', $company->id)->exists()) {
                return response()->json(['error' => 'Slug đã tồn tại.'], 422);
            }
            $company->slug = $slug;
        }

        if (array_key_exists('name', $validated)) {
            $company->name = trim($validated['name']);
        }
        if (array_key_exists('description', $validated)) {
            $company->description = $validated['description'] ?? '';
        }
        if (array_key_exists('logo', $validated)) {
            $newLogo = trim((string) ($validated['logo'] ?? ''));
            $newLogoVal = $newLogo !== '' ? $newLogo : null;
            if ($company->logo && $company->logo !== $newLogoVal) {
                StorageCleanup::deletePublicPath($company->logo);
            }
            $company->logo = $newLogoVal;
        }
        if (array_key_exists('status', $validated) && $validated['status']) {
            $company->status = $validated['status'];
        }
        if (array_key_exists('order', $validated) && $validated['order'] !== null) {
            $company->sort_order = (int) $validated['order'];
        }

        $company->save();

        return response()->json(['company' => $company->toApiArray()]);
    }

    public function uploadLogo(Request $request, string $id): JsonResponse
    {
        $company = Company::query()->find($id);
        if (! $company) {
            return response()->json(['error' => 'Không tìm thấy đơn vị.'], 404);
        }

        $settings = AppSetting::getConfig();
        $maxKb = max(1, (int) $settings['maxUploadMb']) * 1024;

        $request->validate([
            'file' => ['required', 'file', "max:{$maxKb}", 'mimes:jpg,jpeg,png,gif,webp,svg,bmp,avif'],
        ], [
            'file.max' => "Logo vượt quá dung lượng tối đa {$settings['maxUploadMb']} MB.",
            'file.mimes' => 'Logo phải là ảnh định dạng JPG, PNG, GIF, WEBP, SVG, BMP hoặc AVIF.',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $timeTag = base_convert((string) ((int) (microtime(true) * 1000)), 10, 36);
        $storedName = "logo-{$timeTag}-".Str::lower(Str::random(6)).".{$ext}";
        $dir = "uploads/{$company->id}/logo";

        $disk = Storage::disk('public');
        $diskPath = $disk->putFileAs($dir, $file, $storedName);
        if (! $diskPath) {
            return response()->json(['error' => 'Không lưu được ảnh logo vào storage.'], 500);
        }

        $oldLogo = $company->logo;
        $publicPath = '/'.str_replace('\\', '/', $diskPath);
        $company->logo = $publicPath;
        $company->save();

        if ($oldLogo && $oldLogo !== $publicPath) {
            StorageCleanup::deletePublicPath($oldLogo);
        }

        return response()->json(['company' => $company->toApiArray()]);
    }

    public function destroy(string $id): JsonResponse
    {
        $company = Company::query()->find($id);
        if (! $company) {
            return response()->json(['error' => 'Không tìm thấy công ty.'], 404);
        }

        $company->delete();

        // Xóa thư mục uploads của công ty
        $disk = Storage::disk('public');
        $companyDir = 'uploads/'.$id;
        if ($disk->exists($companyDir)) {
            $disk->deleteDirectory($companyDir);
        }

        return response()->json(['ok' => true]);
    }
}
