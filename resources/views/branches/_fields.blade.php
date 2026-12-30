@foreach (['name' => 'Nama cabang', 'location' => 'Lokasi singkat', 'address' => 'Alamat', 'email' => 'Email resepsionis', 'phone' => 'No. WhatsApp resepsionis'] as $key => $label)
    <label class="br-f">{{ $label }}
        <input class="input" name="{{ $key }}" type="{{ $key === 'email' ? 'email' : ($key === 'phone' ? 'tel' : 'text') }}" value="{{ $errors->getBag($bag)->any() ? old($key) : $branch?->$key }}" @required($key === 'name')>
        @error($key, $bag) <small role="alert">{{ $message }}</small> @enderror
    </label>
@endforeach
