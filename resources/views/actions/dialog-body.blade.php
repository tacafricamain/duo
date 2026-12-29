@if ($dialog->text !== null)<p id="{{ $id }}-text" class="duo-dialog-text">{{ $dialog->text }}</p>@endif
{{ $dialog->content }}
{{ $dialog->form }}
