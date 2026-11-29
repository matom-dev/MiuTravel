<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Agency;
use App\Models\CarRental;
use App\Models\Category;
use App\Models\Hotel;
use App\Models\Location;
use App\Models\Tour;
use App\Services\PublicContentTranslator;
use Illuminate\Console\Command;

class WarmPublicTranslations extends Command
{
    protected $signature = 'localization:warm {--locale=* : Target languages, default en, ko, ja} {--pace=6500 : Minimum milliseconds between provider calls} {--check : Report missing public translations without calling the provider}';
    protected $description = 'Cache translations of published travel content without sending customer information';

    public function handle(PublicContentTranslator $translator): int
    {
        if (!$this->option('check') && (!config('localization.content.enabled') || !config('localization.content.api_key'))) {
            $this->error('Public content translation is disabled. Enable it only after authorising the configured translation provider.');
            return self::FAILURE;
        }

        $locales = $this->option('locale') ?: ['en', 'ko', 'ja'];
        $translator->setPace((int) $this->option('pace'));
        $remaining = 0;
        foreach ($locales as $locale) {
            if (!in_array($locale, ['en', 'ko', 'ja'], true)) {
                $this->error('Unsupported target language.');
                return self::FAILURE;
            }
            foreach ([Tour::class, Article::class, Hotel::class, CarRental::class, Category::class, Location::class, Agency::class] as $model) {
                $query = match ($model) {
                    Tour::class => Tour::visibleToCustomers(),
                    Category::class => Category::where('c_status', 1),
                    Agency::class => Agency::where('active', 1),
                    default => $model::active(),
                };
                $abort = false;
                $query->select(['id', PublicContentTranslator::VISIBILITY[$model][0], ...PublicContentTranslator::FIELDS[$model]])->chunkById(5, function ($records) use ($translator, $locale, $model, &$abort, &$remaining) {
                    if ($this->option('check')) {
                        $remaining += count($translator->missing([$records], $locale));
                        return;
                    }
                    $translator->warm([$records], $locale);
                    $stats = $translator->statistics();
                    $this->line($locale.' '.class_basename($model).': '.$records->count().' records; '.$stats['translated'].' translated, '.$stats['failed'].' failed.'.($stats['last_error'] ? ' Last error: '.$stats['last_error'] : ''));
                    if ($stats['last_error'] && $stats['last_error'] !== 'protected-content-validation') {
                        $abort = true;
                        return false;
                    }
                });
                if ($abort) {
                    $this->error('Translation provider unavailable; completed translations have been retained.');
                    return self::FAILURE;
                }
                $this->line($locale.': '.$model.' processed.');
            }
        }
        $stats = $translator->statistics();
        if ($this->option('check')) {
            $this->info('Missing public text segments: '.$remaining);
            return $remaining > 0 ? self::FAILURE : self::SUCCESS;
        }
        $this->info('Translated '.$stats['translated'].' text segments; '.$stats['failed'].' failed.');
        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
