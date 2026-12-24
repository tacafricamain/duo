@island(name: 'dialogs')
    <div>
        @foreach ($this->dialogViews() as $dialog)
            {{-- wire:ignore.self: the browser owns the "open" attribute, so a redraw can't close the dialog. --}}
            <dialog wire:key="dialog-{{ $dialog->id }}" wire:ignore.self class="duo-dialog" aria-labelledby="duo-title-{{ $dialog->depth }}"
                    x-data="duoDialog({{ $dialog->depth }})" x-on:cancel.prevent="dismiss()"
                    x-on:duo-invalid.window="$event.detail.depth === {{ $dialog->depth }} && focusError()">
                <form wire:submit="submitDialog({{ $dialog->depth }})" novalidate>
                    <h2 id="duo-title-{{ $dialog->depth }}">{{ $dialog->title }}</h2>
                    @if ($dialog->text)
                        <p class="duo-muted">{{ $dialog->text }}</p>
                    @endif

                    <div class="duo-fields">
                        @foreach ($dialog->fields as $field)
                            <div class="duo-field">
                                <label for="{{ $field->id }}">{{ $field->label }}</label>
                                @if ($field->type === 'select')
                                    <select id="{{ $field->id }}" class="duo-input" wire:model="{{ $field->path }}" @if ($field->error) aria-invalid="true" aria-describedby="{{ $field->id }}-error" @endif>
                                        <option value="">Choose…</option>
                                        @foreach ($field->options as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @if ($field->createAction)
                                        <button {{ $field->createAction->attributes() }} class="duo-btn is-text">{{ $field->createAction->label }}</button>
                                    @endif
                                @else
                                    <input id="{{ $field->id }}" type="{{ $field->type }}" class="duo-input" wire:model="{{ $field->path }}" autocomplete="off" @if ($field->error) aria-invalid="true" aria-describedby="{{ $field->id }}-error" @endif>
                                @endif
                                @if ($field->error)
                                    <p id="{{ $field->id }}-error" class="duo-error">{{ $field->error }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <footer>
                        <button type="button" class="duo-btn is-text" x-on:click="dismiss()">Cancel</button>
                        <button type="submit" @class(['duo-btn', 'is-danger' => $dialog->danger, 'is-filled' => ! $dialog->danger])>{{ $dialog->submitLabel }}</button>
                    </footer>
                </form>
            </dialog>
        @endforeach
    </div>
@endisland
