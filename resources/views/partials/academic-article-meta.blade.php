@foreach ($academicMetaTags as $tag)
    <meta name="{{ $tag['name'] }}" content="{{ $tag['content'] }}" data-academic-meta="1">
@endforeach
