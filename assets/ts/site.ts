import { startHouse } from './house.ts';
import { startEstimator } from './estimator.ts';
import { startQuoteForm } from './quote-form.ts';
import { startPipe } from './pipe.ts';
import { startAudience } from './audience.ts';
import { startCallBar } from './call-bar.ts';

startEstimator();
startHouse();
startCallBar();
startAudience();
startQuoteForm();
void startPipe();
