<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Audit trail of the attributes listed in the model's recordedAttributes(). */
trait RecordsChanges
{
    use LogsActivity;

    /** @return list<string> */
    abstract protected function recordedAttributes(): array;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->recordedAttributes())
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
