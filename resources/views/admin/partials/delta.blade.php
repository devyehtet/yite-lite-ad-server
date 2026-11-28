@if ($change === null)
  <span class="delta flat" title="No data for the previous period">new</span>
@elseif ($change > 0)
  <span class="delta up" title="vs previous period">↑ {{ number_format($change, 1) }}%</span>
@elseif ($change < 0)
  <span class="delta down" title="vs previous period">↓ {{ number_format(abs($change), 1) }}%</span>
@else
  <span class="delta flat">0%</span>
@endif
