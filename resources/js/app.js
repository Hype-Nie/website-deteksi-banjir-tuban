import { initNavbar } from './ui/navbar';
import { initThemeToggle } from './ui/theme';
import { initValidation } from './ui/validation';
import { initMotion } from './ui/motion';
import { initMap } from './flood/map';
import { initBenchmark } from './flood/benchmark';
import { initPrediction } from './flood/prediction';

async function bootstrap() {
    if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
        await import('@oddbird/popover-polyfill');
    }

    initNavbar();
    initThemeToggle();
    initMotion();
    initValidation();
    initMap();
    initBenchmark();
    initPrediction();
}

bootstrap();
