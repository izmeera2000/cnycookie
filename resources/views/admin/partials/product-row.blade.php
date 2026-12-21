<tr data-product-row-id="{{ $product->id }}" data-product-name="{{ $product->name }}">
    <td>
        <div class="product-table-name">
            <img src="{{ $product->image_url }}" alt="">
            <span>{{ $product->name }}</span>
        </div>
    </td>
    <td>{{ $product->category }}</td>
    <td>RM {{ number_format($product->price, 2) }}</td>
    <td>{{ number_format($product->commission_rate, 2) }}%</td>
    <td><span class="{{ $product->stock <= 3 ? 'stock-critical' : '' }}">{{ $product->stock }}</span></td>
    <td><span class="status-pill {{ $product->is_active ? 'status-paid' : 'status-cancelled' }}">{{ $product->is_active ? 'Visible' : 'Hidden' }}</span></td>
    <td>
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
                data-stock="{{ $product->stock }}"
                data-image-url="{{ $product->image_url }}"
                data-description="{{ $product->description }}"
                data-featured="{{ $product->is_featured ? '1' : '0' }}"
                data-active="{{ $product->is_active ? '1' : '0' }}"
            >Edit</button>
            @if ($product->is_active)
                <form action="{{ route('admin.products.destroy', $product) }}" method="post" class="hide-product-form" data-confirm-hide>
                    @csrf
                    @method('DELETE')
                    <button class="remove-link" type="submit">Hide</button>
                </form>
            @endif
        </div>
    </td>
</tr>
