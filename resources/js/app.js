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

    if (currencies.includes(savedCurrency)) {
        activeCurrency = savedCurrency;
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

    updateCurrencyPrices();
});
