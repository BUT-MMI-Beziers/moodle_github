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
 * Draws a commit graph next to the server-rendered commit list.
 *
 * Each list item carries data-sha and data-parents (space separated); the graph is purely
 * decorative (aria-hidden), the list stays readable without JavaScript.
 *
 * Written in ES5 on purpose: amd/build/gitgraph.min.js is a plain copy of this file, so the
 * plugin can be maintained without the Moodle grunt toolchain.
 *
 * @module     mod_githubsubmission/gitgraph
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {
    'use strict';

    var LANE_WIDTH = 16;
    var MARGIN = 10;
    var DOT_RADIUS = 4;
    var COLORS = ['#0366d6', '#28a745', '#d73a49', '#6f42c1', '#e36209', '#0598d1', '#d876e3'];

    /**
     * Assign a lane to every commit (commits are ordered newest first).
     *
     * For each row the result tells: the lane of the commit, the lanes that converge into it,
     * the lanes opened towards its extra parents and the expected commit of every lane after it.
     *
     * @param {Array} commits Objects with sha and parents
     * @return {Array} Layout rows
     */
    var layout = function(commits) {
        var lanes = [];
        var rows = [];

        var freeLane = function() {
            var index = lanes.indexOf(null);
            if (index === -1) {
                lanes.push(null);
                index = lanes.length - 1;
            }
            return index;
        };

        commits.forEach(function(commit) {
            var lane = lanes.indexOf(commit.sha);
            if (lane === -1) {
                lane = freeLane();
            }

            // Other lanes waiting for this commit end here (branches merging into it).
            var incoming = [];
            lanes.forEach(function(expected, index) {
                if (index !== lane && expected === commit.sha) {
                    incoming.push(index);
                    lanes[index] = null;
                }
            });

            var forks = [];
            var merges = [];
            if (commit.parents.length === 0) {
                lanes[lane] = null;
            } else {
                lanes[lane] = commit.parents[0];
                commit.parents.slice(1).forEach(function(parent) {
                    var existing = lanes.indexOf(parent);
                    if (existing !== -1) {
                        merges.push(existing);
                    } else {
                        var target = freeLane();
                        lanes[target] = parent;
                        forks.push(target);
                    }
                });
            }

            rows.push({
                sha: commit.sha,
                lane: lane,
                incoming: incoming,
                forks: forks,
                merges: merges,
                after: lanes.slice()
            });
        });

        return rows;
    };

    /**
     * Lane centre.
     *
     * @param {Number} lane
     * @return {Number}
     */
    var laneX = function(lane) {
        return MARGIN + lane * LANE_WIDTH;
    };

    /**
     * Draw an edge between two points.
     *
     * @param {CanvasRenderingContext2D} ctx
     * @param {Number} x1
     * @param {Number} y1
     * @param {Number} x2
     * @param {Number} y2
     * @param {String} color
     */
    var edge = function(ctx, x1, y1, x2, y2, color) {
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(x1, y1);
        if (x1 === x2) {
            ctx.lineTo(x2, y2);
        } else {
            var mid = (y1 + y2) / 2;
            ctx.bezierCurveTo(x1, mid, x2, mid, x2, y2);
        }
        ctx.stroke();
    };

    /**
     * Render the graph.
     *
     * @param {HTMLElement} container
     */
    var draw = function(container) {
        var canvas = container.querySelector('canvas');
        var items = Array.prototype.slice.call(container.querySelectorAll('li[data-sha]'));
        if (!canvas || !canvas.getContext || items.length === 0) {
            return;
        }

        var commits = items.map(function(item) {
            var parents = (item.getAttribute('data-parents') || '').split(' ').filter(function(sha) {
                return sha !== '';
            });
            return {sha: item.getAttribute('data-sha'), parents: parents};
        });
        var rows = layout(commits);

        var maxlane = 0;
        rows.forEach(function(row) {
            maxlane = Math.max(maxlane, row.lane, row.after.length - 1);
        });

        var width = laneX(maxlane) + MARGIN;
        // Reserve the room first: the padding can change line wrapping, hence the row positions.
        container.style.paddingLeft = (width + 8) + 'px';

        var top = container.getBoundingClientRect().top;
        var ys = items.map(function(item) {
            var box = item.getBoundingClientRect();
            return box.top - top + box.height / 2;
        });
        var height = container.scrollHeight;
        var ratio = window.devicePixelRatio || 1;

        canvas.width = width * ratio;
        canvas.height = height * ratio;
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';

        var ctx = canvas.getContext('2d');
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, width, height);

        rows.forEach(function(row, i) {
            var y = ys[i];
            var nexty = i + 1 < rows.length ? ys[i + 1] : height;
            var next = rows[i + 1];

            row.after.forEach(function(expected, lane) {
                if (expected === null) {
                    return;
                }
                var startx = row.forks.indexOf(lane) !== -1 ? laneX(row.lane) : laneX(lane);
                var endx = (next && next.sha === expected) ? laneX(next.lane) : laneX(lane);
                edge(ctx, startx, y, endx, nexty, COLORS[lane % COLORS.length]);
            });
            row.merges.forEach(function(lane) {
                var endx = (next && next.sha === row.after[lane]) ? laneX(next.lane) : laneX(lane);
                edge(ctx, laneX(row.lane), y, endx, nexty, COLORS[lane % COLORS.length]);
            });
        });

        rows.forEach(function(row, i) {
            ctx.fillStyle = COLORS[row.lane % COLORS.length];
            ctx.beginPath();
            ctx.arc(laneX(row.lane), ys[i], DOT_RADIUS, 0, 2 * Math.PI);
            ctx.fill();
        });
    };

    return {
        layout: layout,

        /**
         * Initialise the graph of a history container.
         *
         * @param {String} containerid
         */
        init: function(containerid) {
            var container = document.getElementById(containerid);
            if (!container) {
                return;
            }
            draw(container);
            var timer = null;
            window.addEventListener('resize', function() {
                clearTimeout(timer);
                timer = setTimeout(function() {
                    draw(container);
                }, 150);
            });
        }
    };
});
