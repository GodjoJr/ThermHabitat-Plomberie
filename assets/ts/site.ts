import { startHouse } from './house.ts';
import { startEstimator } from './estimator.ts';
import { startQuoteForm } from './quote-form.ts';
import { startPipe } from './pipe.ts';
import { startAudience } from './audience.ts';
import { startBackToTop, startCallBar } from './call-bar.ts';

startEstimator();
startHouse();
startCallBar();
startBackToTop();
startAudience();
startQuoteForm();
void startPipe();
