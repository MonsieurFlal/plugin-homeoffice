const assert = require('node:assert/strict')
const fs = require('node:fs')
const vm = require('node:vm')

const controls = {}
for (let day = 1; day <= 7; day++) controls['day' + day] = { value: '' }
for (let index = 0; index < 5; index++) controls['keywords' + index] = { value: '' }
const type = { value: '', addEventListener: function (event, handler) { this.handler = handler } }
const calendarEnabled = { checked: false, addEventListener: function (event, handler) { this.handler = handler } }
const calendarSettings = { style: {} }
const person = { style: {} }
const tbody = { appendChild: function (element) { this.last = element } }
const document = {
  getElementById: function (id) {
    return { 'homeoffice-type': type, 'homeoffice-ical-enabled': calendarEnabled, 'homeoffice-ical-settings': calendarSettings }[id]
  },
  querySelectorAll: function () { return [person] },
  querySelector: function (selector) {
    if (selector === '#table_cmd tbody') return tbody
    const key = selector.match(/data-l2key="([^"]+)"/)[1]
    return controls[key]
  },
  createElement: function () {
    const typeCell = {}
    return {
      setAttribute: function (name, value) { this[name] = value },
      querySelector: function () { return typeCell },
      setJeeValues: function (value, selector) { this.values = value; this.selector = selector }
    }
  }
}
const context = { document }
vm.createContext(context)
vm.runInContext(fs.readFileSync('desktop/js/homeoffice.js', 'utf8'), context)
context.printEqLogic({ configuration: {} })
assert.equal(type.value, 'person')
assert.equal(controls.day1.value, 'Bureau')
assert.equal(controls.keywords2.value, '#TT,Télétravail')
assert.equal(person.style.display, '')
assert.equal(calendarEnabled.checked, false)
assert.equal(calendarSettings.style.display, 'none')
calendarEnabled.checked = true
calendarEnabled.handler()
assert.equal(calendarSettings.style.display, '')
controls.keywords2.value = 'Personnalisé'
calendarEnabled.checked = false
calendarEnabled.handler()
assert.equal(calendarSettings.style.display, 'none')
assert.equal(controls.keywords2.value, 'Personnalisé')

context.printEqLogic({ configuration: { icalUrl: ' https://example.com/agenda ' } })
assert.equal(calendarEnabled.checked, true)
assert.equal(calendarSettings.style.display, '')
context.printEqLogic({ configuration: { icalUrl: 'https://example.com/agenda', icalEnabled: '0' } })
assert.equal(calendarEnabled.checked, false)
assert.equal(calendarSettings.style.display, 'none')
context.printEqLogic({ configuration: { icalEnabled: 1 } })
assert.equal(calendarEnabled.checked, true)
assert.equal(calendarSettings.style.display, '')

type.value = 'global'
type.handler()
assert.equal(person.style.display, 'none')
const equipment = { configuration: { type: 'global' }, cmd: [{ id: 1 }] }
context.saveEqLogic(equipment)
assert.equal(equipment.cmd.length, 0)

const command = { id: 12, name: 'Statut', type: 'info', subType: 'string', htmlstate: '<span>Repos</span>' }
context.addCmdToTable(command)
assert.equal(tbody.last['data-cmd_id'], 12)
assert.equal(tbody.last.values, command)
assert.equal(tbody.last.selector, '.cmdAttr')
assert.equal(tbody.last.innerHTML.includes('data-action="test"'), false)
context.addCmdToTable({ id: 13, type: 'action', subType: 'select' })
assert.equal(tbody.last.innerHTML.includes('data-action="test"'), true)
console.log('Tests interface homeoffice réussis')
