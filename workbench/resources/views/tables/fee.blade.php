<x-duo::chip size="sm" :tone="$record->fee > 0 ? 'warning' : null">{{ $record->fee > 0 ? 'Has to pay' : 'Free' }}</x-duo::chip>
