@once
<script type="importmap">{!! json_encode(['imports' => ['three' => asset('vendor/three/build/three.module.js'), 'three/addons/' => rtrim(asset('vendor/three/examples/jsm'), '/').'/']], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endonce
