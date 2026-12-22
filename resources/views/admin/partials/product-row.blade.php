<tr data-product-row-id="{{ $product->id }}" data-product-name="{{ $product->name }}">
    <td>
        <div class="product-table-name">
            <img src="{{ $product->image_url }}" alt="">
            <span>{{ $product->name }}</span>
        </div>
    </td>
    <td data-label="Category">{{ $product->category }}</td>
    <td data-label="Price">RM {{ number_format($product->price, 2) }}</td>
    <td data-label="Commission">
        {{ $product->commission_type === 'fixed' ? 'RM '.number_format($product->commission_rate, 2) : number_format($product->commission_rate, 2).'%' }}
    </td>
    <td data-label="Stock"><span class="{{ $product->stock <= 3 ? 'stock-critical' : '' }}">{{ $product->stock }}</span></td>
    <td data-label="Visibility">
        <form action="{{ route('admin.products.toggle-visibility', $product) }}" method="post" class="visibility-toggle-form">
            @csrf
            @method('PATCH')
            <button
                class="visibility-toggle {{ $product->is_active ? 'visibility-toggle-on' : 'visibility-toggle-off' }}"
                type="submit"
                aria-label="{{ $product->is_active ? 'Hide '.$product->name.' from the storefront' : 'Show '.$product->name.' in the storefront' }}"
                aria-pressed="{{ $product->is_active ? 'true' : 'false' }}"
            >
                <span class="visibility-toggle-track" aria-hidden="true"><span></span></span>
                <span>{{ $product->is_active ? 'Visible' : 'Hidden' }}</span>
            </button>
        </form>
    </td>
    <td data-label="Actions">
        <div class="product-actions">
            <button
                class="button button-outline button-small"
                type="button"
                data-edit-product
                data-bs-toggle="modal"
                data-bs-target="#editProductModal"
                data-update-url="{{ route('admin.products.update', $product) }}"
                data-name="{{ $product->name }}"
                data-category="{{ $product->category }}"
                data-price="{{ $product->price }}"
                data-commission-rate="{{ $product->commission_rate }}"
                data-commission-type="{{ $product->commission_type }}"
                data-stock="{{ $product->stock }}"
                data-image-url="{{ $product->image_url }}"
                data-description="{{ $product->description }}"
                data-featured="{{ $product->is_featured ? '1' : '0' }}"
                data-active="{{ $product->is_active ? '1' : '0' }}"
            >Edit</button>
        </div>
    </td>
</tr>
