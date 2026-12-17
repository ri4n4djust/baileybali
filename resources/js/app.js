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
    const accountTabs = document.querySelector('[data-account-tabs]');

    if (accountTabs) {
        const tabList = accountTabs.querySelector('[data-account-tab-list]');
        const tabs = Array.from(accountTabs.querySelectorAll('[data-account-tab]'));
        const panels = accountTabs.querySelectorAll('[data-account-panel]');
        const selectTab = (name) => {
            tabs.forEach((tab) => {
                const selected = tab.dataset.accountTab === name;
                tab.setAttribute('aria-selected', String(selected));
                tab.tabIndex = selected ? 0 : -1;
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.accountPanel !== name;
            });
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => selectTab(tab.dataset.accountTab));
            tab.addEventListener('keydown', (event) => {
                let nextIndex;
                if (event.key === 'ArrowRight') {
                    nextIndex = (index + 1) % tabs.length;
                } else if (event.key === 'ArrowLeft') {
                    nextIndex = (index - 1 + tabs.length) % tabs.length;
                } else if (event.key === 'Home') {
                    nextIndex = 0;
                } else if (event.key === 'End') {
                    nextIndex = tabs.length - 1;
                } else {
                    return;
                }

                event.preventDefault();
                selectTab(tabs[nextIndex].dataset.accountTab);
                tabs[nextIndex].focus();
            });
        });

        selectTab(accountTabs.dataset.initialTab);
        tabList.hidden = false;
    }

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

    const heroSlides = document.querySelectorAll('[data-hero-slide]');
    const heroSlideshowToggle = document.querySelector('[data-hero-slideshow-toggle]');

    if (heroSlides.length > 1 && heroSlideshowToggle) {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let currentSlide = 0;
        let slideshowTimer = null;

        const setSlideshowPlaying = (playing) => {
            window.clearInterval(slideshowTimer);
            slideshowTimer = null;
            heroSlideshowToggle.textContent = playing ? 'Pause slideshow' : 'Play slideshow';

            if (playing) {
                slideshowTimer = window.setInterval(() => {
                    heroSlides[currentSlide].classList.replace('opacity-100', 'opacity-0');
                    currentSlide = (currentSlide + 1) % heroSlides.length;
                    heroSlides[currentSlide].classList.replace('opacity-0', 'opacity-100');
                }, 5000);
            }
        };

        heroSlideshowToggle.classList.remove('hidden');
        heroSlideshowToggle.addEventListener('click', () => setSlideshowPlaying(slideshowTimer === null));
        reducedMotion.addEventListener('change', (event) => {
            if (event.matches) {
                setSlideshowPlaying(false);
            }
        });
        setSlideshowPlaying(!reducedMotion.matches);
    }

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
        const pricingTiers = JSON.parse(bookingPrice.dataset.pricingTiers || '[]');
        const charterRates = JSON.parse(bookingPrice.dataset.charterRates || '[]');
        const bookingOptions = document.querySelectorAll('input[name="booking_option"]');
        const charterDetails = bookingPrice.querySelector('[data-charter-price-details]');
        const charterTotal = bookingPrice.querySelector('[data-charter-total]');
        const charterQuote = bookingPrice.querySelector('[data-charter-quote]');
        const discountedUnit = bookingPrice.querySelector('[data-booking-discounted-unit]');
        const regularUnit = bookingPrice.querySelector('[data-booking-regular-unit]');
        const originalPriceRow = bookingPrice.querySelector('[data-booking-original-price-row]');
        const discountedPriceRow = bookingPrice.querySelector('[data-booking-discounted-price-row]');
        const regularPriceRow = bookingPrice.querySelector('[data-booking-regular-price-row]');
        const originalTotalRow = bookingPrice.querySelector('[data-booking-original-total-row]');
        const activeMobileDiscount = document.querySelector('[data-active-mobile-discount]');
        const discountTierElements = document.querySelectorAll('[data-discount-tier]');
        const mobileUnit = document.querySelector('[data-booking-mobile-unit]');
        const mobileLabel = document.querySelector('[data-booking-mobile-label]');
        const mobileQuote = document.querySelector('[data-booking-mobile-quote]');

        const updateBookingPrice = () => {
            const count = Number(participants.value);
            const valid = /^[1-9]\d*$/.test(participants.value) && participants.validity.valid && Number.isInteger(count);
            const isCharter = document.querySelector('input[name="booking_option"]:checked')?.value === 'car_charter';
            const charterRate = valid ? charterRates.find((item) => count >= Number(item.min_people) && count <= Number(item.max_people)) : null;

            details.hidden = !valid || isCharter;
            error.hidden = valid;
            if (charterDetails) charterDetails.hidden = !valid || !isCharter;
            if (mobileUnit) mobileUnit.hidden = !valid || (isCharter && !charterRate);
            if (mobileQuote) mobileQuote.hidden = !valid || !isCharter || Boolean(charterRate);
            if (mobileLabel) mobileLabel.textContent = isCharter ? 'Price per vehicle' : 'Price per person';
            if (activeMobileDiscount && (!valid || isCharter)) activeMobileDiscount.hidden = true;

            if (!valid) {
                return;
            }

            if (charterTotal && charterQuote) {
                charterTotal.hidden = !charterRate;
                charterQuote.hidden = Boolean(charterRate);
                if (charterRate) {
                    charterTotal.dataset.priceUsd = (Math.round(Number(charterRate.price) * 100) / 100).toFixed(2);
                    delete charterTotal.dataset.priceIdr;
                    charterTotal.textContent = formatCurrency(charterTotal.dataset.priceUsd);
                }
            }

            travelerCount.textContent = count;
            const tier = pricingTiers.find((item) => count >= Number(item.min_people) && count <= Number(item.max_people));
            const percentage = tier ? Math.max(0, Math.min(100, Number(tier.discount_percentage))) : 0;
            const currentUnitPriceInCents = Math.round((regularUnitPriceInCents * (10000 - Math.round(percentage * 100))) / 10000);
            const hasDiscount = percentage > 0;

            total.dataset.priceUsd = ((currentUnitPriceInCents * count) / 100).toFixed(2);
            delete total.dataset.priceIdr;
            total.textContent = formatCurrency(total.dataset.priceUsd);

            if (regularTotal) {
                regularTotal.dataset.priceUsd = ((regularUnitPriceInCents * count) / 100).toFixed(2);
                delete regularTotal.dataset.priceIdr;
                regularTotal.textContent = formatCurrency(regularTotal.dataset.priceUsd);
            }

            if (discountedUnit) {
                discountedUnit.dataset.priceUsd = (currentUnitPriceInCents / 100).toFixed(2);
                delete discountedUnit.dataset.priceIdr;
                discountedUnit.textContent = formatCurrency(discountedUnit.dataset.priceUsd);
            }

            if (mobileUnit) {
                if (!isCharter || charterRate) {
                    mobileUnit.dataset.priceUsd = isCharter
                        ? (Math.round(Number(charterRate.price) * 100) / 100).toFixed(2)
                        : (currentUnitPriceInCents / 100).toFixed(2);
                    delete mobileUnit.dataset.priceIdr;
                    mobileUnit.textContent = formatCurrency(mobileUnit.dataset.priceUsd);
                }
            }

            if (regularUnit) {
                regularUnit.dataset.priceUsd = (regularUnitPriceInCents / 100).toFixed(2);
                delete regularUnit.dataset.priceIdr;
                regularUnit.textContent = formatCurrency(regularUnit.dataset.priceUsd);
            }

            if (originalPriceRow) originalPriceRow.hidden = !hasDiscount;
            if (discountedPriceRow) discountedPriceRow.hidden = !hasDiscount;
            if (regularPriceRow) regularPriceRow.hidden = hasDiscount;
            if (originalTotalRow) originalTotalRow.hidden = !hasDiscount;

            if (activeMobileDiscount) {
                activeMobileDiscount.hidden = !hasDiscount || isCharter;
                if (hasDiscount) {
                    activeMobileDiscount.textContent = `${Number(percentage).toString().replace(/\.0$/, '')}% OFF`;
                }
            }

            discountTierElements.forEach((tierElement) => {
                const minPeople = Number(tierElement.dataset.minPeople);
                const maxPeople = Number(tierElement.dataset.maxPeople);
                const isActive = count >= minPeople && count <= maxPeople;
                const badge = tierElement.querySelector('[data-tier-badge]');

                tierElement.classList.toggle('border-emerald-600', isActive);
                tierElement.classList.toggle('bg-emerald-50', isActive);
                tierElement.classList.toggle('ring-1', isActive);
                tierElement.classList.toggle('ring-emerald-100', isActive);
                tierElement.classList.toggle('border-stone-200', !isActive);
                tierElement.classList.toggle('bg-white', !isActive);

                if (badge) {
                    badge.classList.toggle('bg-emerald-700', isActive);
                    badge.classList.toggle('text-white', isActive);
                    badge.classList.toggle('bg-amber-100', !isActive);
                    badge.classList.toggle('text-amber-900', !isActive);
                }
            });
        };

        participants.addEventListener('input', updateBookingPrice);
        bookingOptions.forEach((option) => option.addEventListener('change', updateBookingPrice));
        updateBookingPrice();
    }

    if (mobileHeader) {
        const mobileTableOfContents = document.querySelector('[data-toc-mobile-header-offset]');
        const syncMobileLayout = () => {
            if (mobileTableOfContents) {
                const headerVisible = mobileViewport.matches && !mobileHeader.classList.contains('-translate-y-full');
                mobileTableOfContents.style.setProperty('--toc-top-offset', `${headerVisible ? mobileHeader.offsetHeight : 0}px`);
            }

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
            syncMobileLayout();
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
            syncMobileLayout();
        });

        mobileHeader.addEventListener('focusin', () => {
            mobileHeader.classList.remove('-translate-y-full');
            syncMobileLayout();
        });

        window.addEventListener('resize', syncMobileLayout, { passive: true });
        if (mobileTableOfContents && 'ResizeObserver' in window) {
            new ResizeObserver(syncMobileLayout).observe(mobileHeader);
        }
        syncMobileLayout();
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

    document.querySelectorAll('[data-scroll-group]').forEach((group) => {
        const track = group.querySelector('[data-scroll-track]');
        const controls = group.querySelector('[data-scroll-controls]');
        const previous = group.querySelector('[data-scroll-previous]');
        const next = group.querySelector('[data-scroll-next]');

        if (!track || !controls || !previous || !next) {
            return;
        }

        const updateControls = () => {
            previous.disabled = track.scrollLeft <= 0;
            next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
        };
        const scroll = (direction) => {
            track.scrollBy({
                left: direction * track.clientWidth,
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
            });
        };

        controls.hidden = false;
        previous.addEventListener('click', () => scroll(-1));
        next.addEventListener('click', () => scroll(1));
        track.addEventListener('scroll', updateControls, { passive: true });
        window.addEventListener('resize', updateControls);
        updateControls();
    });

    const catalogGrid = document.querySelector('[data-catalog-grid]');
    const catalogLoadMore = document.querySelector('[data-catalog-load-more]');

    if (catalogGrid && catalogLoadMore) {
        let visibleCount = 12;
        const catalogItems = Array.from(catalogGrid.querySelectorAll('[data-catalog-item]'));

        catalogLoadMore.addEventListener('click', () => {
            visibleCount += 12;

            catalogItems.forEach((item) => {
                const itemIndex = Number(item.dataset.catalogIndex);
                item.hidden = itemIndex > visibleCount;
            });

            if (visibleCount >= catalogItems.length) {
                catalogLoadMore.hidden = true;
            }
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

    const tableOfContents = document.querySelector('[data-table-of-contents]');

    if (tableOfContents) {
        const richText = document.querySelector('#description .rich-text');
        const linksContainer = tableOfContents.querySelector('[data-toc-track]');
        const linksTrack = linksContainer;

        if (richText) {
            const usedIds = new Set();

            richText.querySelectorAll('h2').forEach((heading, index) => {
                const baseId = heading.textContent
                    .trim()
                    .toLowerCase()
                    .normalize('NFKD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-|-$/g, '') || `section-${index + 1}`;

                let id = baseId;
                let suffix = 2;

                while (usedIds.has(id) || document.getElementById(id)) {
                    id = `${baseId}-${suffix}`;
                    suffix += 1;
                }

                usedIds.add(id);
                heading.id = id;
                heading.classList.add('scroll-mt-28');

                const link = document.createElement('a');
                link.dataset.tocLink = '';
                link.href = `#${id}`;
                link.textContent = heading.textContent.trim();
                link.className = 'toc-link shrink-0 rounded-full px-2.5 py-1 text-xs font-bold text-slate-600 transition';
                linksContainer.appendChild(link);
            });
        }

        const tocLinks = Array.from(tableOfContents.querySelectorAll('[data-toc-link]'));
        const targets = tocLinks
            .map((link) => document.querySelector(link.hash))
            .filter((target) => target instanceof HTMLElement);

        const activateLink = (targetId) => {
            tocLinks.forEach((link) => {
                const active = link.hash === `#${targetId}`;

                if (active) {
                    link.setAttribute('aria-current', 'true');
                    if (linksTrack) {
                        const trackRect = linksTrack.getBoundingClientRect();
                        const linkRect = link.getBoundingClientRect();
                        const offset = linkRect.left - trackRect.left;
                        const left = linksTrack.scrollLeft + offset - (linksTrack.clientWidth - linkRect.width) / 2;

                        linksTrack.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
                    }
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        tocLinks.forEach((link) => {
            link.addEventListener('click', (event) => {
                event.preventDefault();
                const target = document.querySelector(link.hash);

                if (target) {
                    if (tableOfContents.hasAttribute('data-toc-mobile-header-offset') && mobileHeader && mobileViewport.matches) {
                        const headerHeight = mobileHeader.offsetHeight;
                        const headerVisible = !mobileHeader.classList.contains('-translate-y-full');
                        const baseOffset = tableOfContents.offsetHeight + 12;
                        const targetPosition = target.getBoundingClientRect().top;
                        const scrollingUp = targetPosition < baseOffset + (headerVisible ? headerHeight : 0) + 4;
                        const offset = baseOffset + (scrollingUp ? headerHeight : 0);

                        window.scrollTo({ top: window.scrollY + targetPosition - offset, behavior: 'smooth' });
                    } else {
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                    history.replaceState(null, '', link.hash);
                }
            });
        });

        if (targets.length > 0 && 'IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                const visible = entries
                    .filter((entry) => entry.isIntersecting)
                    .sort((a, b) => b.intersectionRatio - a.intersectionRatio);

                if (visible[0]) {
                    activateLink(visible[0].target.id);
                }
            }, {
                rootMargin: '-20% 0px -65% 0px',
                threshold: [0, 0.25, 0.5, 1],
            });

            targets.forEach((target) => observer.observe(target));
        }

        if (targets[0]) {
            activateLink(targets[0].id);
        }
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
            const showMore = gallery.querySelector('[data-itinerary-gallery-more]');
            const previous = gallery.querySelector('[data-itinerary-previous]');
            const next = gallery.querySelector('[data-itinerary-next]');

            if (showMore) {
                showMore.addEventListener('click', () => {
                    const additionalPhotos = galleryPhotos.slice(5);

                    additionalPhotos.forEach((photo) => {
                        photo.hidden = false;
                    });
                    showMore.hidden = true;
                    additionalPhotos[0]?.focus();
                });
            }

            if (previous && next) {
                previous.hidden = false;
                next.hidden = false;

                const updateNavigation = () => {
                    previous.disabled = track.scrollLeft <= 1;
                    next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
                };

                previous.addEventListener('click', () => track.scrollBy({ left: -track.clientWidth, behavior: 'smooth' }));
                next.addEventListener('click', () => track.scrollBy({ left: track.clientWidth, behavior: 'smooth' }));
                track.addEventListener('scroll', updateNavigation, { passive: true });
                window.addEventListener('resize', updateNavigation);
                updateNavigation();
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
