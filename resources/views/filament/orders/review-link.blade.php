<div class="space-y-4" data-review-link-modal>
    @if (isset($order))
        <div>
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Order</p>
            <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $order->order_number }} - {{ $order->product_name }}</p>
        </div>
    @endif

    <div>
        <label for="review-link-url" class="text-sm font-semibold text-gray-700 dark:text-gray-300">Review URL</label>
        <input
            id="review-link-url"
            type="text"
            readonly
            value="{{ $url }}"
            class="mt-2 w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
        >
    </div>

    <div class="flex flex-wrap gap-2">
        <button
            type="button"
            data-review-copy
            data-url="{{ $url }}"
            class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-500"
        >
            Copy Link
        </button>
        <button
            type="button"
            data-review-share
            data-url="{{ $url }}"
            data-title="Share your review"
            class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
        >
            Share
        </button>
        <a
            href="https://wa.me/?text={{ urlencode(isset($order) ? 'Please share your review for '.$order->product_name.': '.$url : 'Please share your customer review: '.$url) }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center justify-center rounded-lg border border-emerald-300 px-4 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-700 dark:text-emerald-300"
        >
            WhatsApp
        </a>
    </div>

    <p data-review-copy-status class="hidden text-sm font-semibold text-emerald-700 dark:text-emerald-300" aria-live="polite">
        Link copied.
    </p>
</div>

<script>
    (() => {
        const modal = document.currentScript.previousElementSibling;
        if (!modal) {
            return;
        }

        const copyButton = modal.querySelector('[data-review-copy]');
        const shareButton = modal.querySelector('[data-review-share]');
        const status = modal.querySelector('[data-review-copy-status]');

        copyButton?.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(copyButton.dataset.url);
                if (status) {
                    status.classList.remove('hidden');
                    copyButton.textContent = 'Copied';
                }
            } catch {
                const input = modal.querySelector('#review-link-url');
                input?.select();
                document.execCommand('copy');
                if (status) {
                    status.classList.remove('hidden');
                    copyButton.textContent = 'Copied';
                }
            }
        });

        shareButton?.addEventListener('click', async () => {
            if (navigator.share) {
                await navigator.share({
                    title: shareButton.dataset.title,
                    text: 'Please share your customer review.',
                    url: shareButton.dataset.url,
                });
            } else {
                copyButton?.click();
            }
        });
    })();
</script>
