// Public site: landing page and reservation flow.
import Alpine from './alpine';
import { detailsForm, mockCheckout, otpForm } from './booking';
import { availability, countdown, lightbox, slideshow, ticketsDialog } from './landing';
import { startSnow } from './snow';

Alpine.data('availability', availability);
Alpine.data('countdown', countdown);
Alpine.data('detailsForm', detailsForm);
Alpine.data('lightbox', lightbox);
Alpine.data('mockCheckout', mockCheckout);
Alpine.data('otpForm', otpForm);
Alpine.data('slideshow', slideshow);
Alpine.data('ticketsDialog', ticketsDialog);
Alpine.start();

const snow = document.querySelector('canvas[data-snow]');
if (snow) {
    // Decoration waits until the page is loaded and usable.
    const start = () => setTimeout(() => startSnow(snow), 1200);
    document.readyState === 'complete' ? start() : window.addEventListener('load', start, { once: true });
}
