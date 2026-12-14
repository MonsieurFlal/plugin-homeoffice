var originalHomeofficeType = 'person'

function showPersonSettings() {
  const isPerson = document.getElementById('homeoffice-type').value !== 'global'
  document.querySelectorAll('.homeoffice-person').forEach(function (element) {
    element.style.display = isPerson ? '' : 'none'
  })
}

function showCalendarSettings() {
  const enabled = document.getElementById('homeoffice-ical-enabled').checked
  document.getElementById('homeoffice-ical-settings').style.display = enabled ? '' : 'none'
}

document.getElementById('homeoffice-type').addEventListener('change', showPersonSettings)
document.getElementById('homeoffice-ical-enabled').addEventListener('change', showCalendarSettings)

function printEqLogic(equipment) {
  const configuration = equipment.configuration || {}
  const enabled = configuration.icalEnabled === undefined
    ? (configuration.icalUrl || '').trim() !== ''
    : String(configuration.icalEnabled) === '1'
  document.getElementById('homeoffice-ical-enabled').checked = enabled
  originalHomeofficeType = configuration.type || 'person'
  if (!configuration.type) {
    document.getElementById('homeoffice-type').value = originalHomeofficeType
  }
  for (let day = 1; day <= 7; day++) {
    if (configuration['day' + day] === undefined) {
      document.querySelector('.eqLogicAttr[data-l2key="day' + day + '"]').value = 'Bureau'
    }
  }
  const defaults = ['Congés', 'Déplacement', '#TT,Télétravail', 'Bureau', 'Repos']
  defaults.forEach(function (value, index) {
    if (configuration['keywords' + index] === undefined) {
      document.querySelector('.eqLogicAttr[data-l2key="keywords' + index + '"]').value = value
    }
  })
  showPersonSettings()
  showCalendarSettings()
}

function saveEqLogic(equipment) {
  if (equipment.configuration.type !== originalHomeofficeType) {
    equipment.cmd = []
  }
  return equipment
}

function addCmdToTable(command) {
  const row = document.createElement('tr')
  row.className = 'cmd'
  row.setAttribute('data-cmd_id', command.id)
  row.innerHTML = '<td><span class="cmdAttr" data-l1key="id"></span></td>' +
    '<td><input class="cmdAttr form-control input-sm" data-l1key="name"></td>' +
    '<td class="homeoffice-cmd-type"></td>' +
    '<td><label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible"> {{Afficher}}</label> ' +
    '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized"> {{Historiser}}</label></td>' +
    '<td><span class="cmdAttr" data-l1key="htmlstate"></span></td>' +
    '<td><a class="btn btn-default btn-xs cmdAction" data-action="configure"><i class="fas fa-cogs"></i></a> ' +
    (command.type === 'action' ? '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> {{Tester}}</a>' : '') + '</td>'
  row.querySelector('.homeoffice-cmd-type').textContent = command.type + ' / ' + command.subType
  document.querySelector('#table_cmd tbody').appendChild(row)
  row.setJeeValues(command, '.cmdAttr')
}
