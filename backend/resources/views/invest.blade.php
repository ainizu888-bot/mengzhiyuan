<!DOCTYPE html>
<html lang="zh-CN">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $title }}</title>
    @if(!empty($description))
      <meta name="description" content="{{ $description }}" />
    @endif
  </head>
  <body>
    <main>
      <header>
        <h1>{{ $title }}</h1>
        @if(!empty($description))
          <p>{{ $description }}</p>
        @endif
        @if(!empty($hero_image))
          <p>
            <img src="{{ asset('storage/' . ltrim($hero_image, '/')) }}" alt="{{ $title }}" />
          </p>
        @endif
      </header>

      @php
        $blocks = is_array($blocks ?? null) ? $blocks : [];
        usort($blocks, function ($a, $b) {
          $ao = is_array($a) && array_key_exists('order', $a) ? (int) $a['order'] : 0;
          $bo = is_array($b) && array_key_exists('order', $b) ? (int) $b['order'] : 0;
          return $ao <=> $bo;
        });
      @endphp

      @foreach($blocks as $block)
        @php
          $type = is_array($block) && array_key_exists('type', $block) ? (string) $block['type'] : 'text';
          $btitle = is_array($block) && array_key_exists('title', $block) ? (string) $block['title'] : '';
          $text = is_array($block) && array_key_exists('text', $block) ? (string) $block['text'] : '';
          $image = is_array($block) && array_key_exists('image', $block) ? (string) $block['image'] : '';
        @endphp
        <section>
          @if($btitle !== '')
            <h2>{{ $btitle }}</h2>
          @endif
          @if($type === 'image' && $image !== '')
            <p><img src="{{ asset('storage/' . ltrim($image, '/')) }}" alt="{{ $btitle !== '' ? $btitle : $title }}" /></p>
          @endif
          @if($text !== '')
            <p>{!! nl2br(e($text)) !!}</p>
          @endif
        </section>
      @endforeach
    </main>
  </body>
</html>

