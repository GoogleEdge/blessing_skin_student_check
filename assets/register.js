(function () {
  'use strict'

  const pluginName = 'student-identity-check'
  const containerId = 'student-check-fields'

  const fieldDefinitions = [
    {
      name: 'student_motto',
      label: 'motto',
      hint: 'motto_hint',
      icon: 'fa-school',
      required: true,
      maxLength: 255,
    },
    {
      name: 'class_code',
      label: 'class',
      icon: 'fa-users',
      required: true,
      inputMode: 'numeric',
      pattern: '[1-9][0-9]{2}',
      maxLength: 3,
    },
    {
      name: 'seat_number',
      label: 'seat',
      icon: 'fa-chair',
      required: true,
      inputMode: 'numeric',
      pattern: '[1-9][0-9]{0,2}',
      maxLength: 3,
    },
    {
      name: 'real_name',
      label: 'name',
      icon: 'fa-id-card',
      required: true,
      maxLength: 64,
    },
    {
      name: 'qq_notice_char',
      label: 'qq',
      hint: 'qq_hint',
      icon: 'fa-comment-alt',
      required: false,
      maxLength: 1,
    },
  ]

  const fallbackText = {
    zh: {
      motto: '旧校训（必须包含“明德厚学笃行致远”八字）',
      motto_hint: '可带空格、标点或其它文字，系统会忽略空白、标点和符号。',
      class: '班级编号（如七年十班填写710）',
      seat: '座位号',
      name: '真实姓名',
      qq: 'QQ群公告第一个字（可选）',
      qq_hint: 'QQ群：:group；填写时只输入群公告的第一个字。',
    },
    en: {
      motto: 'Old school motto (must contain all eight required characters)',
      motto_hint: 'Whitespace, punctuation and symbols may be included and will be ignored.',
      class: 'Class code (for example, 710 for grade 7 class 10)',
      seat: 'Seat number',
      name: 'Real name',
      qq: 'First character of QQ announcement (optional)',
      qq_hint: 'QQ group: :group; enter only the first character of the announcement.',
    },
  }

  function language() {
    return document.documentElement.lang === 'en' ? 'en' : 'zh'
  }

  function groupNumber() {
    const element = document.getElementById('student-check-config')
    if (!element) {
      return ''
    }

    try {
      const config = JSON.parse(element.textContent || '{}')
      return typeof config.qq_group === 'string' ? config.qq_group : ''
    } catch (_error) {
      return ''
    }
  }

  function translate(key) {
    const fullKey = pluginName + '.' + key
    const translator = globalThis.trans
    let result = ''

    if (typeof translator === 'function') {
      const translated = translator(fullKey)
      if (translated && translated !== fullKey) {
        result = translated
      }
    }

    if (!result) {
      result = fallbackText[language()][key] || key
    }

    return result.replace(':group', groupNumber() || (language() === 'en' ? 'not configured' : '未配置'))
  }

  function createField(field) {
    const wrapper = document.createElement('div')
    wrapper.className = 'input-group mb-3'
    wrapper.dataset.studentCheckField = field.name
    wrapper.title = field.hint ? translate(field.hint) : translate(field.label)

    const input = document.createElement('input')
    input.type = 'text'
    input.className = 'form-control'
    input.name = field.name
    input.id = 'student-check-' + field.name
    input.placeholder = translate(field.label)
    input.setAttribute('aria-label', translate(field.label))
    input.autocomplete = 'off'
    input.spellcheck = false

    if (field.required) {
      input.required = true
    }
    if (field.inputMode) {
      input.inputMode = field.inputMode
    }
    if (field.pattern) {
      input.pattern = field.pattern
    }
    if (field.maxLength) {
      input.maxLength = field.maxLength
    }

    const iconContainer = document.createElement('div')
    iconContainer.className = 'input-group-append'

    const iconWrapper = document.createElement('div')
    iconWrapper.className = 'input-group-text'

    const icon = document.createElement('i')
    icon.className = 'fas ' + field.icon
    icon.setAttribute('aria-hidden', 'true')

    iconWrapper.appendChild(icon)
    iconContainer.appendChild(iconWrapper)
    wrapper.appendChild(input)
    wrapper.appendChild(iconContainer)

    return wrapper
  }

  function addFields() {
    if (document.getElementById(containerId)) {
      return
    }

    const form = document.querySelector('main form')
    if (!form) {
      return
    }

    const container = document.createElement('div')
    container.id = containerId
    container.dataset.studentCheck = 'true'

    fieldDefinitions.forEach((field) => {
      container.appendChild(createField(field))
    })

    const gamepad = form.querySelector('.fa-gamepad')
    const identityField = gamepad && gamepad.closest('.input-group')

    if (identityField && identityField.parentNode === form) {
      identityField.after(container)
      return
    }

    const submitRow = form.querySelector('.d-flex')
    if (submitRow) {
      form.insertBefore(container, submitRow)
    } else {
      form.appendChild(container)
    }
  }

  function valuesFromForm() {
    const values = {}

    fieldDefinitions.forEach((field) => {
      const input = document.querySelector('#student-check-' + field.name)
      values[field.name] = input ? input.value : ''
    })

    return values
  }

  function addValuesToRequest(request) {
    if (!request || String(request.method).toUpperCase() !== 'POST') {
      return
    }
    if (request.url !== '/auth/register') {
      return
    }

    const values = valuesFromForm()

    if (request.data instanceof FormData) {
      Object.keys(values).forEach((key) => request.data.set(key, values[key]))
      return
    }

    if (!request.data || typeof request.data !== 'object') {
      request.data = {}
    }

    Object.assign(request.data, values)
  }

  function register() {
    if (!globalThis.blessing || !globalThis.blessing.event) {
      window.setTimeout(register, 0)
      return
    }

    globalThis.blessing.event.on('mounted', addFields)
    globalThis.blessing.event.on('beforeFetch', addValuesToRequest)
    window.setTimeout(addFields, 0)
  }

  register()
})()
