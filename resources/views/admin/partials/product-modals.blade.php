<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content product-modal">
            <form action="{{ route('admin.products.store') }}" method="post" data-product-form="create">
                @csrf
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title" id="addProductModalLabel">Add a cookie</h2>
                        <p class="modal-subtitle">Add a fresh favourite to your menu.</p>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="product-modal-grid">
                        <label>Name<input class="form-control" name="name" required maxlength="120"></label>
                        <label>Category
                            <select class="form-select" name="category" required>
                                <option value="Traditional">Traditional</option>
                                <option value="Crispy">Crispy</option>
                                <option value="Assorted">Assorted</option>
                            </select>
                        </label>
                        <label>Price (RM)<input class="form-control" name="price" type="number" step="0.01" min="0.01" max="9999" required></label>
                        <label>Commission type
                            <select class="form-select" name="commission_type" data-commission-type required>
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed amount (RM)</option>
                            </select>
                        </label>
                        <label>Commission value<input class="form-control" name="commission_rate" type="number" step="0.01" min="0" max="100" value="0" required></label>
                        <label>Stock (jars)<input class="form-control" name="stock" type="number" min="0" max="10000" required></label>
                        <div class="product-modal-wide product-image-field">
                            <span class="product-image-label">Cookie picture</span>
                            <div class="product-image-upload">
                                <div class="product-image-preview">
                                    <img data-product-image-preview alt="Cookie picture preview" hidden>
                                    <span data-product-image-placeholder><i class="bi bi-image"></i></span>
                                </div>
                                <label class="product-image-dropzone" for="add-product-image">
                                    <input id="add-product-image" class="product-image-input" name="image" type="file" accept="image/jpeg,image/png,image/webp" required data-product-image-input>
                                    <span><i class="bi bi-cloud-arrow-up"></i> Choose a picture</span>
                                    <small>JPG, PNG or WEBP, up to 5 MB</small>
                                </label>
                                <input name="image_url" type="hidden">
                            </div>
                        </div>
                        <label class="product-modal-wide">Short description<textarea class="form-control" name="description" rows="3" maxlength="500" required></textarea></label>
                        <label class="admin-check"><input type="checkbox" name="is_featured" value="1"> Show as a bestseller</label>
                        <label class="admin-check"><input type="checkbox" name="is_active" value="1" checked> Visible in storefront</label>
                    </div>
                    <div class="alert alert-danger product-form-errors d-none" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="button button-red" type="submit">Add to cookie menu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content product-modal">
            <form action="#" method="post" data-product-form="update">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title" id="editProductModalLabel">Edit cookie</h2>
                        <p class="modal-subtitle">Update its details, price or storefront visibility.</p>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="product-modal-grid">
                        <label>Name<input class="form-control" name="name" required maxlength="120"></label>
                        <label>Category
                            <select class="form-select" name="category" required>
                                <option value="Traditional">Traditional</option>
                                <option value="Crispy">Crispy</option>
                                <option value="Assorted">Assorted</option>
                            </select>
                        </label>
                        <label>Price (RM)<input class="form-control" name="price" type="number" min="0.01" max="9999" step="0.01" required></label>
                        <label>Commission type
                            <select class="form-select" name="commission_type" data-commission-type required>
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed amount (RM)</option>
                            </select>
                        </label>
                        <label>Commission value<input class="form-control" name="commission_rate" type="number" step="0.01" min="0" max="100" required></label>
                        <label>Stock (jars)<input class="form-control" name="stock" type="number" min="0" max="10000" required></label>
                        <div class="product-modal-wide product-image-field">
                            <span class="product-image-label">Cookie picture</span>
                            <div class="product-image-upload">
                                <div class="product-image-preview">
                                    <img data-product-image-preview alt="Cookie picture preview" hidden>
                                    <span data-product-image-placeholder><i class="bi bi-image"></i></span>
                                </div>
                                <label class="product-image-dropzone" for="edit-product-image">
                                    <input id="edit-product-image" class="product-image-input" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-product-image-input>
                                    <span><i class="bi bi-cloud-arrow-up"></i> Choose a new picture</span>
                                    <small>Leave empty to keep the current picture</small>
                                </label>
                                <input name="image_url" type="hidden">
                            </div>
                        </div>
                        <label class="product-modal-wide">Short description<textarea class="form-control" name="description" rows="3" maxlength="500" required></textarea></label>
                        <label class="admin-check"><input type="checkbox" name="is_featured" value="1"> Show as a bestseller</label>
                        <label class="admin-check"><input type="checkbox" name="is_active" value="1"> Visible in storefront</label>
                    </div>
                    <div class="alert alert-danger product-form-errors d-none" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="button button-red" type="submit">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="product-toast" class="toast text-bg-success border-0" role="status" aria-live="polite" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"></div>
            <button class="btn-close btn-close-white me-2 m-auto" type="button" data-bs-dismiss="toast" aria-label="Dismiss"></button>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/admin-products.js') }}?v={{ filemtime(public_path('js/admin-products.js')) }}-{{ filesize(public_path('js/admin-products.js')) }}" defer></script>
@endpush
