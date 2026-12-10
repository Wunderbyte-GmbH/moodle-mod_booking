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

import { mount, flushPromises } from '@vue/test-utils';
import { createStore } from 'vuex';
import BookingDashboard from '../../components/BookingDashboard.vue';

const tabs = [
  { id: 1, name: 'Tab 1', contextid: 11 },
  { id: 2, name: 'Tab 2', contextid: 22 },
];

const mountDashboard = async (state = {}) => {
  const fetchTab = vi.fn(() => []);
  const store = createStore({
    state: {
      tabs: tabs,
      content: { name: 'Sample Content' },
      strings: {},
      ...state,
    },
    actions: {
      fetchTab: fetchTab,
    },
  });
  const wrapper = mount(BookingDashboard, {
    global: {
      plugins: [store],
      stubs: {
        notifications: true,
        TabInformation: true,
        BookingStats: true,
        StatisticsView: true,
        CapabilityButtons: true,
        CapabilityOptions: true,
      },
    },
  });
  await flushPromises();
  return { wrapper, fetchTab };
};

describe('BookingDashboard', () => {
  it('loads the dashboard and renders one tab per entry', async () => {
    const { wrapper, fetchTab } = await mountDashboard();

    expect(fetchTab).toHaveBeenCalledTimes(1);
    expect(fetchTab.mock.calls[0][1]).toEqual({ coursecategoryid: 0, contextid: 0 });
    expect(wrapper.findAll('.navouter .nav-item').length).toBe(tabs.length);
    // With content, the three content tabs are shown instead of the skeleton.
    expect(wrapper.findAll('#myTab [role="tab"]').length).toBe(3);
    expect(wrapper.find('.loading-animation').exists()).toBe(false);
  });

  it('activates a tab on click and loads its data', async () => {
    const { wrapper, fetchTab } = await mountDashboard();

    await wrapper.findAll('.navouter .nav-link')[1].trigger('click');
    await flushPromises();

    expect(wrapper.findAll('.navouter .nav-link')[1].classes()).toContain('active');
    expect(fetchTab.mock.calls[1][1]).toEqual({ coursecategoryid: 2, contextid: 22 });
  });

  it('filters the tabs with the search bar', async () => {
    const { wrapper } = await mountDashboard();

    await wrapper.find('input[type="text"]').setValue(tabs[0].name);

    expect(wrapper.findAll('.navouter .nav-item').length).toBe(1);
  });

  it('shows skeletons while tabs and content are missing', async () => {
    const { wrapper } = await mountDashboard({ tabs: [], content: null });

    expect(wrapper.findAll('.skeleton-tab').length).toBe(3);
    expect(wrapper.find('#myTab').exists()).toBe(false);
    expect(wrapper.findAll('.loading-animation').length).toBeGreaterThan(0);
  });
});
