// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Unit tests for the FilterSearchbar Vue component.
 *
 * @package    mod_booking
 * @copyright  2024 Wunderbyte GmbH <info@wunderbyte.at>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import { createStore } from 'vuex';
import { mount } from '@vue/test-utils';
import CapabilityButtons from '../../../components/helper/CapabilityButtons.vue';

describe('CapabilityButtons', () => {
  const configCapability = [
    { id: 1, capability: 'capabilityone' },
    { id: 2, capability: 'capabilitytwo' },
  ];

  const mountButtons = () => mount(CapabilityButtons, {
    props: {
      configlist: configCapability,
      activeTab: 0,
      changesMade: { changesMade: false },
    },
    global: {
      plugins: [createStore({ state: { strings: {} } })],
    },
  });

  it('renders one button per capability', () => {
    const wrapper = mountButtons();

    expect(wrapper.findAll('button.btn-outline-primary').length).toBe(configCapability.length);
    // The action buttons of a chosen capability are not shown yet.
    expect(wrapper.find('button.btn-warning').exists()).toBe(false);
  });

  it('opens a capability and returns to the list with the back button', async () => {
    const wrapper = mountButtons();

    await wrapper.findAll('button.btn-outline-primary')[0].trigger('click');

    // The chosen capability is reported to the parent and the action buttons replace the list.
    expect(wrapper.emitted().capabilityClicked[0][0]).toEqual(configCapability[0]);
    expect(wrapper.findAll('button.btn-outline-primary').length).toBe(0);
    expect(wrapper.find('button.btn-warning').exists()).toBe(true);

    // Without unsaved changes, the back button leads straight back to the list.
    await wrapper.find('button.btn-secondary').trigger('click');

    expect(wrapper.emitted().capabilityClicked[1][0]).toBe(null);
    expect(wrapper.findAll('button.btn-outline-primary').length).toBe(configCapability.length);
  });
});
