<div class="strip" @isset($id) id="{{ $id }}" @endisset>
  <span class="adtag">Ad</span>
  <div class="ic" data-r="ic" style="background:{{ $ad->color }}">@if ($ad->image_path)<img src="{{ $ad->imageUrl() }}" alt="">@else{{ $ad->icon ?: '❀' }}@endif</div>
  <div class="tx"><div class="t" data-r="t">{{ $ad->title ?: 'Ad title' }}</div><div class="b" data-r="b">{{ $ad->body }}</div></div>
  <div class="c" data-r="c" style="background:{{ $ad->color }}">{{ $ad->cta }}</div>
  <span class="x">✕</span>
</div>
