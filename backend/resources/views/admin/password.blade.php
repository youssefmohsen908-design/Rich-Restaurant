@extends('layouts.admin')
@section('title', __('تغيير كلمة المرور'))
@section('heading', __('تغيير كلمة المرور'))
@section('content')
<form class="card form" style="max-width:520px" method="POST" action="{{ route('admin.password.update') }}">
  @csrf @method('PUT')
  @foreach([['current_password',__('كلمة المرور الحالية'),'current-password'],['password',__('كلمة المرور الجديدة'),'new-password'],['password_confirmation',__('تأكيد كلمة المرور الجديدة'),'new-password']] as [$name,$label,$ac])
    <div class="field">
      <label for="{{ $name }}">{{ $label }}</label>
      <div class="pw"><input id="{{ $name }}" class="ltr" type="password" name="{{ $name }}" required autocomplete="{{ $ac }}"><button type="button" data-toggle-pw="{{ $name }}" aria-label="{{ __('إظهار أو إخفاء') }}"><i class="fa-solid fa-eye"></i></button></div>
      @if($name === 'password')<small>10 {{ __('أحرف على الأقل، وتحتوي على حروف وأرقام') }}.</small>@endif
    </div>
  @endforeach
  <div class="form-actions"><button class="btn" type="submit"><i class="fa-solid fa-key"></i> {{ __('تغيير كلمة المرور') }}</button></div>
</form>
@endsection
