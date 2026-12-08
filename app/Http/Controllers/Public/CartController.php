<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\AddToCartRequest;
use App\Http\Requests\Public\CheckoutCartRequest;
use App\Http\Requests\Public\UpdateCartItemRequest;
use App\Services\Cart\CartService;
use App\Services\WhatsApp\WhatsAppLinkGenerator;
use App\Services\WhatsApp\WhatsAppSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class CartController extends Controller
{
    public function index(CartService $cartService, WhatsAppSettingsService $settingsService): View
    {
        $summary = $cartService->summary();

        return view('pages.public.cart', [
            'summary' => $summary,
            'whatsappConfigured' => $settingsService->isConfigured(),
        ]);
    }

    public function store(AddToCartRequest $request, CartService $cartService): RedirectResponse
    {
        $productId = (int) $request->validated('product_id');
        $quantity = (int) ($request->validated('quantity') ?? 1);

        $result = $cartService->addItem($productId, $quantity);

        $target = $request->validated('redirect_to') === 'cart'
            ? redirect()->route('cart.index')
            : redirect()->back();

        return $result->isSuccess
            ? $target->with('cart_status', $result->message)
            : $target->with('cart_error', $result->message);
    }

    public function update(UpdateCartItemRequest $request, int $product, CartService $cartService): RedirectResponse
    {
        $quantity = (int) $request->validated('quantity');
        $result = $cartService->updateQuantity($product, $quantity);

        return $result->isSuccess
            ? redirect()->route('cart.index')->with('cart_status', $result->message)
            : redirect()->route('cart.index')->with('cart_error', $result->message);
    }

    public function destroy(int $product, CartService $cartService): RedirectResponse
    {
        $cartService->removeItem($product);

        return redirect()
            ->route('cart.index')
            ->with('cart_status', 'Produk dihapus dari keranjang.');
    }

    public function clear(CartService $cartService): RedirectResponse
    {
        $cartService->clear();

        return redirect()
            ->route('cart.index')
            ->with('cart_status', 'Keranjang belanja berhasil dikosongkan.');
    }

    public function checkout(
        CheckoutCartRequest $request,
        CartService $cartService,
        WhatsAppLinkGenerator $whatsAppLinkGenerator,
    ): RedirectResponse|View {
        try {
            $summary = $cartService->summary();

            if ($summary->isEmpty()) {
                return redirect()
                    ->route('cart.index')
                    ->with('cart_error', 'Keranjang belanja masih kosong.');
            }

            if ($summary->hasStaleItems()) {
                return redirect()
                    ->route('cart.index')
                    ->with('cart_error', 'Beberapa produk di keranjang tidak lagi tersedia. Hapus item yang bermasalah sebelum melanjutkan ke WhatsApp.');
            }

            $result = $whatsAppLinkGenerator->generateForCart(
                summary: $summary,
                customerName: $request->validated('customer_name'),
            );

            if (! $result->isSuccess || $result->url === null) {
                Log::warning('Failed to generate cart WhatsApp checkout URL.', [
                    'errors' => $result->errors,
                ]);

                $rawError = (string) ($result->errors[0] ?? '');
                $isCustomerFacingIndonesian = $rawError !== '' && (
                    str_starts_with($rawError, 'Nomor WhatsApp')
                    || str_starts_with($rawError, 'Beberapa produk')
                    || str_starts_with($rawError, 'Keranjang belanja')
                    || str_starts_with($rawError, 'Nama pemesan')
                    || str_starts_with($rawError, 'Template pesan WhatsApp')
                    || str_starts_with($rawError, 'Panjang tautan WhatsApp')
                    || str_starts_with($rawError, 'Pesan WhatsApp tidak dapat dibuat')
                );

                $errorMessage = $isCustomerFacingIndonesian
                    ? $rawError
                    : 'Pemesanan melalui WhatsApp belum dapat diproses saat ini.';

                return redirect()
                    ->route('cart.index')
                    ->with('cart_error', $errorMessage);
            }

            return view('pages.public.checkout-handoff', [
                'summary' => $summary,
                'whatsappUrl' => $result->url,
                'messagePreview' => $result->plainText,
                'customerName' => $request->validated('customer_name'),
            ]);
        } catch (Throwable $exception) {
            Log::error('Unexpected error during WhatsApp cart checkout.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('cart.index')
                ->with('cart_error', 'Pemesanan melalui WhatsApp belum dapat diproses saat ini. Silakan coba lagi.');
        }
    }
}
