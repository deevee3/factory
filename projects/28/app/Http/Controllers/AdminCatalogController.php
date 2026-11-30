<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminCatalogController extends Controller
{
    /**
     * Admin catalog: every product, published or not, with its tool slots
     * and installer file.
     */
    public function index(): View
    {
        return view('admin/catalog', [
            'products' => Product::with('tools')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'kind' => ['required', 'in:starter_pack,pilot'],
            'price_cents' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'system_requirements' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $product = Product::create([
            'name' => $validated['name'],
            'slug' => Str::slug($request->input('slug', $validated['name'])),
            'kind' => $validated['kind'],
            'price_cents' => (int) $validated['price_cents'],
            'description' => $validated['description'] ?? null,
            'system_requirements' => $validated['system_requirements'] ?? null,
            'license_type' => 'one_time',
            'is_published' => (bool) ($validated['is_published'] ?? false),
        ]);

        AdminAction::record($request->user(), 'product_created', $product->id, $product->name);

        return redirect()->route('admin.catalog.index')
            ->with('status', 'Product created: '.$product->name);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'kind' => ['required', 'in:starter_pack,pilot'],
            'price_cents' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'system_requirements' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $product->update([
            'name' => $validated['name'],
            'kind' => $validated['kind'],
            'price_cents' => (int) $validated['price_cents'],
            'description' => $validated['description'] ?? null,
            'system_requirements' => $validated['system_requirements'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? false),
        ]);

        AdminAction::record($request->user(), 'product_updated', $product->id, $product->name);

        return redirect()->route('admin.catalog.index')
            ->with('status', 'Product updated: '.$product->name);
    }

    /**
     * Publish/unpublish toggle — visibility is what the catalog shows.
     */
    public function publish(Request $request, Product $product): RedirectResponse
    {
        $product->is_published = ! $product->is_published;
        $product->save();

        AdminAction::record(
            $request->user(),
            $product->is_published ? 'product_published' : 'product_unpublished',
            $product->id,
            $product->name
        );

        return redirect()->route('admin.catalog.index')
            ->with('status', $product->is_published ? 'Published '.$product->name.'.' : 'Unpublished '.$product->name.'.');
    }

    /**
     * Tool slots included in a product (the "three local tools" of the
     * starter pack).
     */
    public function addTool(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'tool_name' => ['required', 'string', 'max:255'],
        ]);

        $product->tools()->create([
            'tool_name' => $validated['tool_name'],
            'sort_order' => $product->tools()->count() + 1,
        ]);

        AdminAction::record($request->user(), 'tool_added', $product->id, $validated['tool_name']);

        return redirect()->route('admin.catalog.index')
            ->with('status', 'Added '.$validated['tool_name'].' to '.$product->name.'.');
    }

    /**
     * Upload the installer file an owner will download. It is stored on
     * iMac storage; only the tokenized download route can serve it.
     */
    public function uploadInstaller(Request $request, Product $product): RedirectResponse
    {
        $request->validate(['installer' => ['required', 'file', 'max:20480']]);

        $path = Storage::disk('local')->putFile('ownpack-installers', $request->file('installer'));

        if (! $path) {
            return redirect()->route('admin.catalog.index')
                ->with('error', 'The installer file could not be stored on this machine.');
        }

        $product->installer_file_path = $path;
        $product->save();

        // Existing download links point at the product's installer; refresh
        // them so a re-upload serves the new file.
        foreach ($product->licenses()->with('downloads')->get() as $license) {
            foreach ($license->downloads as $download) {
                $download->file_path = $path;
                $download->save();
            }
        }

        AdminAction::record($request->user(), 'installer_uploaded', $product->id, $path);

        return redirect()->route('admin.catalog.index')
            ->with('status', 'Installer uploaded for '.$product->name.'.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $name = $product->name;
        $id = $product->id;
        $product->delete();

        AdminAction::record($request->user(), 'product_deleted', $id, $name);

        return redirect()->route('admin.catalog.index')
            ->with('status', 'Deleted '.$name.'.');
    }

}

