/**
 * Skeleton Shimmer UI Engine
 * Renders FAANG-grade animated placeholders during page loads & AJAX refreshes
 * 
 * Line Limit: Strictly < 150 lines (Global Rule 3)
 * @version 1.0.0
 */

(function (window) {
  'use strict';

  const SkeletonShimmer = {
    /**
     * Render Desktop Table Shimmer Rows
     */
    renderOrderRows(count = 6) {
      let html = '';
      for (let i = 0; i < count; i++) {
        html += `
          <tr class="border-b border-gray-100 dark:border-slate-800/80">
            <td class="px-4 py-3.5"><div class="skeleton-box kb-shimmer-active w-4 h-4 rounded"></div></td>
            <td class="px-4 py-3.5">
              <div class="skeleton-box kb-shimmer-active w-20 h-4 mb-1.5"></div>
              <div class="skeleton-box kb-shimmer-active w-14 h-3"></div>
            </td>
            <td class="px-4 py-3.5">
              <div class="skeleton-box kb-shimmer-active w-28 h-4 mb-1.5"></div>
              <div class="skeleton-box kb-shimmer-active w-24 h-3"></div>
            </td>
            <td class="px-4 py-3.5">
              <div class="skeleton-box kb-shimmer-active w-40 h-4 mb-1.5"></div>
              <div class="skeleton-box kb-shimmer-active w-32 h-3"></div>
            </td>
            <td class="px-4 py-3.5">
              <div class="skeleton-box kb-shimmer-active w-16 h-4 mb-1.5"></div>
              <div class="skeleton-pill kb-shimmer-active w-12 h-3"></div>
            </td>
            <td class="px-4 py-3.5"><div class="skeleton-pill kb-shimmer-active w-24 h-6"></div></td>
            <td class="px-4 py-3.5"><div class="skeleton-pill kb-shimmer-active w-20 h-6"></div></td>
            <td class="px-4 py-3.5">
              <div class="flex items-center gap-2">
                <div class="skeleton-box kb-shimmer-active w-7 h-7 rounded-lg"></div>
                <div class="skeleton-box kb-shimmer-active w-7 h-7 rounded-lg"></div>
                <div class="skeleton-box kb-shimmer-active w-7 h-7 rounded-lg"></div>
              </div>
            </td>
          </tr>
        `;
      }
      return html;
    },

    /**
     * Render Mobile Phone Card Shimmer Placeholders
     */
    renderMobileCards(count = 3) {
      let html = '';
      for (let i = 0; i < count; i++) {
        html += `
          <div class="bg-white dark:bg-slate-850 rounded-2xl border border-gray-200 dark:border-slate-800 p-4 space-y-3 shadow-xs">
            <div class="flex items-center justify-between pb-2 border-b border-gray-100 dark:border-slate-800">
              <div class="skeleton-box kb-shimmer-active w-28 h-4"></div>
              <div class="skeleton-pill kb-shimmer-active w-20 h-6"></div>
            </div>
            <div class="space-y-2">
              <div class="flex items-center gap-2">
                <div class="skeleton-box kb-shimmer-active w-32 h-4"></div>
                <div class="skeleton-pill kb-shimmer-active w-14 h-4"></div>
              </div>
              <div class="skeleton-box kb-shimmer-active w-48 h-3.5"></div>
              <div class="skeleton-box kb-shimmer-active w-full h-8 rounded-lg"></div>
            </div>
            <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-slate-800">
              <div class="skeleton-box kb-shimmer-active w-16 h-5"></div>
              <div class="flex items-center gap-2">
                <div class="skeleton-box kb-shimmer-active w-8 h-8 rounded-xl"></div>
                <div class="skeleton-box kb-shimmer-active w-8 h-8 rounded-xl"></div>
                <div class="skeleton-box kb-shimmer-active w-20 h-8 rounded-xl"></div>
              </div>
            </div>
          </div>
        `;
      }
      return html;
    },

    /**
     * Render Metric / KPI Box Shimmers
     */
    renderStatCards(count = 4) {
      let html = '';
      for (let i = 0; i < count; i++) {
        html += `
          <div class="bg-white dark:bg-slate-850 rounded-2xl border border-gray-200 dark:border-slate-800 p-4 space-y-2 shadow-xs">
            <div class="flex items-center justify-between">
              <div class="skeleton-box kb-shimmer-active w-16 h-3"></div>
              <div class="skeleton-circle kb-shimmer-active w-7 h-7"></div>
            </div>
            <div class="skeleton-box kb-shimmer-active w-20 h-7"></div>
          </div>
        `;
      }
      return html;
    }
  };

  window.SkeletonShimmer = SkeletonShimmer;
})(window);
