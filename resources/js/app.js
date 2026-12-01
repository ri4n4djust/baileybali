const currencyStorageKey = 'baileybali.currency';
const currencies = ['IDR', 'USD', 'AUD', 'SGD'];
const currencyRates = JSON.parse(document.documentElement.dataset.currencyRates);

let activeCurrency = 'IDR';

const formatCurrency = (usdAmount, currency = activeCurrency) => {
    const amount = Number(usdAmount);

    if (!Number.isFinite(amount) || amount < 0) {
        return '';
    }

    if (currency === 'USD') {
        return `USD ${new Intl.NumberFormat('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(amount)}`;
    }

    const rate = Number(currencyRates[currency]);

    if (!Number.isFinite(rate) || rate <= 0) {
        throw new Error(`Missing or invalid USD exchange rate for ${currency}.`);
    }

    if (currency === 'IDR') {
        const cents = Math.round(amount * 100);
        const idr = Math.ceil((cents * rate) / 100000) * 1000;

        return `IDR ${new Intl.NumberFormat('en-US', {
            maximumFractionDigits: 0,
        }).format(idr)}`;
    }

    return `${currency} ${new Intl.NumberFormat(currency === 'AUD' ? 'en-AU' : 'en-SG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount * rate)}`;
};

const updateCurrencyPrices = () => {
    document.querySelectorAll('[data-currency-price]').forEach((element) => {
        const price = activeCurrency === 'IDR' && element.dataset.priceIdr
            ? `IDR ${new Intl.NumberFormat('en-US').format(Number(element.dataset.priceIdr))}`
            : formatCurrency(element.dataset.priceUsd);

        element.textContent = `${element.dataset.pricePrefix || ''}${price}${element.dataset.priceSuffix || ''}`;
    });
};

window.BaileyCurrency = {
    format: formatCurrency,
    update: updateCurrencyPrices,
};

document.addEventListener('DOMContentLoaded', () => {
    const selector = document.querySelector('[data-currency-switch]');
    const savedCurrency = localStorage.getItem(currencyStorageKey);
    const mobileHeader = document.querySelector('[data-mobile-auto-hide-header]');
    const mobileBookingBar = document.querySelector('[data-mobile-booking-bar]');
    const mobileViewport = window.matchMedia('(max-width: 767px)');
    const catalogSearchDialog = document.querySelector('[data-catalog-search-dialog]');
    const catalogSearchTrigger = document.querySelector('[data-open-catalog-search]');
    const catalogSearchClose = document.querySelector('[data-close-catalog-search]');
    const participants = document.querySelector('#participants');
    const bookingPrice = document.querySelector('[data-booking-price]');
    let lastScrollPosition = window.scrollY;
    let scrollFrameRequested = false;

    if (currencies.includes(savedCurrency)) {
        activeCurrency = savedCurrency;
    }

    if (participants && bookingPrice) {
        const details = bookingPrice.querySelector('[data-booking-price-details]');
        const error = bookingPrice.querySelector('[data-booking-price-error]');
        const travelerCount = bookingPrice.querySelector('[data-booking-traveler-count]');
        const total = bookingPrice.querySelector('[data-booking-total]');
        const regularTotal = bookingPrice.querySelector('[data-booking-regular-total]');
        const unitPriceInCents = Math.round(Number(bookingPrice.dataset.unitPriceUsd) * 100);
        const regularUnitPriceInCents = Math.round(Number(bookingPrice.dataset.regularUnitPriceUsd) * 100);

        const updateBookingPrice = () => {
            const count = Number(participants.value);
            const valid = /^[1-9]\d*$/.test(participants.value) && participants.validity.valid && Number.isInteger(count);

            details.hidden = !valid;
            error.hidden = valid;

            if (!valid) {
                return;
            }

            travelerCount.textContent = count;
            total.dataset.priceUsd = ((unitPriceInCents * count) / 100).toFixed(2);
            delete total.dataset.priceIdr;
            total.textContent = formatCurrency(total.dataset.priceUsd);

            if (regularTotal) {
                regularTotal.dataset.priceUsd = ((regularUnitPriceInCents * count) / 100).toFixed(2);
                delete regularTotal.dataset.priceIdr;
                regularTotal.textContent = formatCurrency(regularTotal.dataset.priceUsd);
            }
        };

        participants.addEventListener('input', updateBookingPrice);
        updateBookingPrice();
    }

    if (mobileHeader) {
        const syncBookingBar = () => {
            if (!mobileBookingBar) {
                return;
            }

            const visible = mobileViewport.matches && mobileHeader.classList.contains('-translate-y-full');
            mobileBookingBar.classList.toggle('translate-y-full', !visible);
            mobileBookingBar.inert = !visible;
        };

        const updateHeaderVisibility = () => {
            const currentScrollPosition = Math.max(window.scrollY, 0);
            const scrollDelta = currentScrollPosition - lastScrollPosition;

            if (!mobileViewport.matches || currentScrollPosition === 0) {
                mobileHeader.classList.remove('-translate-y-full');
            } else if (Math.abs(scrollDelta) > 4) {
                mobileHeader.classList.toggle('-translate-y-full', scrollDelta > 0);
            }

            lastScrollPosition = currentScrollPosition;
            scrollFrameRequested = false;
            syncBookingBar();
        };

        window.addEventListener('scroll', () => {
            if (scrollFrameRequested) {
                return;
            }

            scrollFrameRequested = true;
            window.requestAnimationFrame(updateHeaderVisibility);
        }, { passive: true });

        mobileViewport.addEventListener('change', () => {
            lastScrollPosition = window.scrollY;
            mobileHeader.classList.remove('-translate-y-full');
            syncBookingBar();
        });

        mobileHeader.addEventListener('focusin', () => {
            mobileHeader.classList.remove('-translate-y-full');
            syncBookingBar();
        });
    }

    if (selector) {
        selector.value = activeCurrency;
        selector.addEventListener('change', () => {
            if (!currencies.includes(selector.value)) {
                return;
            }

            activeCurrency = selector.value;
            localStorage.setItem(currencyStorageKey, activeCurrency);
            updateCurrencyPrices();
        });
    }

    if (catalogSearchDialog && catalogSearchTrigger) {
        catalogSearchTrigger.addEventListener('click', () => {
            catalogSearchDialog.showModal();
            catalogSearchDialog.querySelector('input')?.focus();
        });

        catalogSearchClose?.addEventListener('click', () => {
            catalogSearchDialog.close();
        });

        catalogSearchDialog.addEventListener('click', (event) => {
            if (event.target === catalogSearchDialog) {
                catalogSearchDialog.close();
            }
        });
    }

    const lightbox = document.querySelector('[data-itinerary-lightbox]');

    if (lightbox) {
        const image = lightbox.querySelector('[data-itinerary-lightbox-image]');
        const caption = lightbox.querySelector('[data-itinerary-lightbox-caption]');
        const navigation = lightbox.querySelector('[data-itinerary-lightbox-navigation]');
        let photos = [];
        let currentPhoto = 0;

        const showPhoto = (index) => {
            currentPhoto = (index + photos.length) % photos.length;
            const photo = photos[currentPhoto];
            image.src = photo.href;
            image.alt = photo.querySelector('img').alt;
            caption.textContent = image.alt;
            navigation.hidden = photos.length < 2;
        };

        document.querySelectorAll('[data-itinerary-gallery]').forEach((gallery) => {
            const track = gallery.querySelector('[data-itinerary-gallery-track]');
            const galleryPhotos = Array.from(gallery.querySelectorAll('[data-itinerary-photo]'));
            const previous = gallery.querySelector('[data-itinerary-previous]');
            const next = gallery.querySelector('[data-itinerary-next]');

            if (previous && next) {
                previous.hidden = false;
                next.hidden = false;
                previous.addEventListener('click', () => track.scrollBy({ left: -track.clientWidth, behavior: 'smooth' }));
                next.addEventListener('click', () => track.scrollBy({ left: track.clientWidth, behavior: 'smooth' }));
            }

            galleryPhotos.forEach((photo, index) => {
                photo.addEventListener('click', (event) => {
                    event.preventDefault();
                    photos = galleryPhotos;
                    showPhoto(index);
                    lightbox.showModal();
                });
            });
        });

        lightbox.querySelector('[data-itinerary-lightbox-close]').addEventListener('click', () => lightbox.close());
        lightbox.querySelector('[data-itinerary-lightbox-previous]').addEventListener('click', () => showPhoto(currentPhoto - 1));
        lightbox.querySelector('[data-itinerary-lightbox-next]').addEventListener('click', () => showPhoto(currentPhoto + 1));
        lightbox.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                lightbox.close();
            } else if (event.key === 'ArrowLeft') {
                showPhoto(currentPhoto - 1);
            } else if (event.key === 'ArrowRight') {
                showPhoto(currentPhoto + 1);
            }
        });
        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox) {
                lightbox.close();
            }
        });
    }

    updateCurrencyPrices();
});
