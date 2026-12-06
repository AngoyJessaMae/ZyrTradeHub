<?php

namespace App\Services;

use App\Enums\{ProductStatus, VendorStatus};
use App\Models\{Category, Product, Role, Unit, User, VendorProfile};
use App\Notifications\MarketplaceNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Exceptions\HttpResponseException;

class AdminMarketplaceService
{
    public function __construct(private readonly AuditService $audit) {}

    public function approveVendor(User $admin, VendorProfile $vendor): VendorProfile
    {
        return DB::transaction(function () use ($admin, $vendor) {
            $locked = VendorProfile::lockForUpdate()->findOrFail($vendor->id);
            if ($locked->status !== VendorStatus::Pending) $this->fail('Only pending vendor applications can be approved.', 409);
            $old = $locked->getAttributes();
            $locked->update(['status' => VendorStatus::Approved->value, 'approved_at' => now(), 'suspended_at' => null, 'suspension_reason' => null, 'application_review_reason' => null]);
            $this->audit->record($admin, 'vendor.approved', $locked, 'success', ['previous_status' => $old['status'] ?? null, 'status' => $locked->status->value]);
            $locked->user?->notify(new MarketplaceNotification('vendor.application.approved', 'Your vendor application was approved.', '/vendor/dashboard', ['vendor_id' => $locked->id]));
            return $locked;
        }, 3);
    }

    public function rejectVendor(User $admin, VendorProfile $vendor, string $reason): VendorProfile
    {
        return DB::transaction(function () use ($admin, $vendor, $reason) {
            $locked = VendorProfile::lockForUpdate()->findOrFail($vendor->id);
            if ($locked->status !== VendorStatus::Pending) $this->fail('Only pending vendor applications can be rejected.', 409);
            $old = $locked->getAttributes();
            $locked->update(['status' => VendorStatus::Suspended->value, 'application_review_reason' => $reason, 'suspended_at' => now(), 'suspension_reason' => $reason]);
            $this->audit->record($admin, 'vendor.rejected', $locked, 'success', ['previous_status' => $old['status'] ?? null, 'status' => $locked->status->value]);
            $locked->user?->notify(new MarketplaceNotification('vendor.application.rejected', 'Your vendor application was not approved.', '/vendor/application', ['vendor_id' => $locked->id]));
            return $locked;
        }, 3);
    }

    public function suspendVendor(User $admin, VendorProfile $vendor, string $reason): VendorProfile
    {
        return DB::transaction(function () use ($admin, $vendor, $reason) {
            $locked = VendorProfile::lockForUpdate()->findOrFail($vendor->id);
            if ($locked->status !== VendorStatus::Approved) $this->fail('Only approved vendors can be suspended.', 409);
            $old = $locked->getAttributes();
            $locked->update(['status' => VendorStatus::Suspended->value, 'suspended_at' => now(), 'suspension_reason' => $reason]);
            $this->audit->record($admin, 'vendor.suspended', $locked, 'success', ['previous_status' => $old['status'] ?? null, 'status' => $locked->status->value]);
            $locked->user?->notify(new MarketplaceNotification('vendor.suspended', 'Your vendor account status changed.', '/vendor/application', ['vendor_id' => $locked->id]));
            return $locked;
        }, 3);
    }

    public function reactivateVendor(User $admin, VendorProfile $vendor): VendorProfile
    {
        return DB::transaction(function () use ($admin, $vendor) {
            $locked = VendorProfile::lockForUpdate()->findOrFail($vendor->id);
            if ($locked->status !== VendorStatus::Suspended) $this->fail('Only suspended vendors can be reactivated.', 409);
            $old = $locked->getAttributes();
            $locked->update(['status' => VendorStatus::Approved->value, 'approved_at' => $locked->approved_at ?: now(), 'suspended_at' => null, 'suspension_reason' => null]);
            $this->audit->record($admin, 'vendor.reactivated', $locked, 'success', ['previous_status' => $old['status'] ?? null, 'status' => $locked->status->value]);
            $locked->user?->notify(new MarketplaceNotification('vendor.reactivated', 'Your vendor account is active again.', '/vendor/dashboard', ['vendor_id' => $locked->id]));
            return $locked;
        }, 3);
    }

    public function changeUserStatus(User $admin, User $account, string $status, ?string $reason = null): User
    {
        return DB::transaction(function () use ($admin, $account, $status, $reason) {
            if (! in_array($status, ['active', 'suspended', 'disabled'], true)) $this->fail('Unsupported account status.');
            $locked = User::lockForUpdate()->with('role')->findOrFail($account->id);
            if ($locked->id === $admin->id || $locked->hasRole('administrator')) $this->fail('Administrator accounts cannot be moderated here.', 403);
            $old = $locked->getAttributes();
            $locked->update(['status' => $status]);
            $this->audit->record($admin, 'account.status_changed', $locked, 'success', ['previous_status' => $old['status'] ?? null, 'status' => $status]);
            return $locked;
        }, 3);
    }

    public function saveCategory(User $admin, ?Category $category, array $data): Category
    {
        return DB::transaction(function () use ($admin, $category, $data) {
            $model = $category ? Category::lockForUpdate()->findOrFail($category->id) : new Category();
            $old = $model->exists ? $model->getAttributes() : null;
            $model->fill(['parent_id' => $data['parent_id'] ?? null, 'name' => $data['name'], 'slug' => $data['slug'] ?: Str::slug($data['name']), 'description' => $data['description'] ?? null, 'is_active' => (bool) ($data['is_active'] ?? true)]);
            $model->save();
            $this->audit->record($admin, $category ? 'category.updated' : 'category.created', $model, 'success');
            return $model;
        }, 3);
    }

    public function archiveCategory(User $admin, Category $category): Category
    {
        return DB::transaction(function () use ($admin, $category) {
            $locked = Category::lockForUpdate()->findOrFail($category->id);
            $old = $locked->getAttributes();
            $locked->update(['is_active' => false]);
            $this->audit->record($admin, 'category.archived', $locked);
            return $locked;
        }, 3);
    }

    public function saveUnit(User $admin, ?Unit $unit, array $data): Unit
    {
        return DB::transaction(function () use ($admin, $unit, $data) {
            $model = $unit ? Unit::lockForUpdate()->findOrFail($unit->id) : new Unit();
            $old = $model->exists ? $model->getAttributes() : null;
            $model->fill(['name' => $data['name'], 'abbreviation' => $data['abbreviation'], 'is_active' => (bool) ($data['is_active'] ?? true)]);
            $model->save();
            $this->audit->record($admin, $unit ? 'unit.updated' : 'unit.created', $model, 'success');
            return $model;
        }, 3);
    }

    public function archiveUnit(User $admin, Unit $unit): Unit
    {
        return DB::transaction(function () use ($admin, $unit) {
            $locked = Unit::lockForUpdate()->findOrFail($unit->id);
            $old = $locked->getAttributes();
            $locked->update(['is_active' => false]);
            $this->audit->record($admin, 'unit.archived', $locked);
            return $locked;
        }, 3);
    }

    public function moderateProduct(User $admin, Product $product, string $status, ?string $reason = null): Product
    {
        return DB::transaction(function () use ($admin, $product, $status, $reason) {
            if (! in_array($status, array_column(ProductStatus::cases(), 'value'), true)) $this->fail('Unsupported product status.');
            $locked = Product::with(['vendor', 'category', 'unit', 'inventory'])->lockForUpdate()->findOrFail($product->id);
            if ($status === ProductStatus::Active->value && ($locked->vendor?->status !== VendorStatus::Approved || ! $locked->inventory || ! $locked->category?->is_active || ! $locked->unit?->is_active)) $this->fail('A product can only be published when its vendor, category, unit, and inventory are active.');
            $old = $locked->getAttributes();
            $locked->update(['status' => $status]);
            $this->audit->record($admin, 'product.moderated', $locked, 'success', ['previous_status' => $old['status'] ?? null, 'status' => $locked->status->value]);
            return $locked;
        }, 3);
    }

    private function fail(string $message, int $status = 422): never { throw new HttpResponseException(response()->json(['message' => $message, 'errors' => ['admin' => [$message]]], $status)); }
}
