document.addEventListener("DOMContentLoaded", function () {
	const scheduleRows = Array.from(document.querySelectorAll("tr[data-schedule-row]"));
	const form = document.querySelector('form[action="/schedule"], form[action="/?op=clinic&act=schedule"]');
	const rowStates = [];
	const blockedRoomDataEl = document.getElementById("schedule_blocked_rooms_data");
	const feedbackDataEl = document.getElementById("schedule_feedback_data");
	let blockedRoomsByDayShift = {};

	if (blockedRoomDataEl) {
		const blockedRaw = blockedRoomDataEl.getAttribute("data-blocked-rooms") || "{}";
		try {
			blockedRoomsByDayShift = JSON.parse(blockedRaw);
		} catch (error) {
			blockedRoomsByDayShift = {};
		}
	}

	if (feedbackDataEl) {
		const successMsg = (feedbackDataEl.getAttribute("data-success") || "").trim();
		if (successMsg !== "") {
			alert(successMsg);
		}
	}

	function normalizeRoomCode(value) {
		return String(value || "").trim().toUpperCase();
	}

	function getSelectedShiftKeys(state) {
		const selectedShiftKeys = [];
		if (state.shiftInputs.morning && state.shiftInputs.morning.checked) {
			selectedShiftKeys.push("morning");
		}
		if (state.shiftInputs.afternoon && state.shiftInputs.afternoon.checked) {
			selectedShiftKeys.push("afternoon");
		}
		if (state.shiftInputs.evening && state.shiftInputs.evening.checked) {
			selectedShiftKeys.push("evening");
		}
		return selectedShiftKeys;
	}

	function getBlockedByOtherSet(state) {
		const blockedSet = new Set();
		const dayKey = String(state.dayIndex);
		const dayData = blockedRoomsByDayShift[dayKey] || blockedRoomsByDayShift[state.dayIndex] || {};
		const selectedShiftKeys = getSelectedShiftKeys(state);

		selectedShiftKeys.forEach(function (shiftKey) {
			const blockedRooms = Array.isArray(dayData[shiftKey]) ? dayData[shiftKey] : [];
			blockedRooms.forEach(function (roomCode) {
				const normalized = normalizeRoomCode(roomCode);
				if (normalized) {
					blockedSet.add(normalized);
				}
			});
		});

		return blockedSet;
	}

	function getTakenRoomSet(excludeState) {
		const takenRooms = new Set();
		rowStates.forEach(function (state) {
			if (state === excludeState) {
				return;
			}
			const roomCode = normalizeRoomCode(state.roomSelect.value);
			if (roomCode) {
				takenRooms.add(roomCode);
			}
		});
		return takenRooms;
	}

	function buildRoomOptions(state, selectedRoomValue) {
		if (!state || !state.roomSelect) {
			return;
		}

		const roomSelect = state.roomSelect;
		const facilityCode = String(state.facilitySelect.value || "").toUpperCase();
		const selectedRoom = normalizeRoomCode(selectedRoomValue);
		const takenRooms = getTakenRoomSet(state);
		const blockedByOther = getBlockedByOtherSet(state);

		roomSelect.innerHTML = '<option value="">-- Chọn phòng --</option>';

		if (!facilityCode) {
			roomSelect.disabled = true;
			return;
		}

		roomSelect.disabled = false;
		for (let i = 1; i <= 20; i += 1) {
			const roomNo = String(i).padStart(2, "0");
			const roomCode = `${facilityCode}${roomNo}`;
			const option = document.createElement("option");
			const isTakenInForm = takenRooms.has(roomCode) && roomCode !== selectedRoom;
			const isTakenByOther = blockedByOther.has(roomCode) && roomCode !== selectedRoom;

			option.value = roomCode;
			option.textContent = isTakenByOther
				? `Phòng ${roomNo} (${roomCode}) - Bac si khac da chon`
				: isTakenInForm
					? `Phòng ${roomNo} (${roomCode}) - Da chon`
				: `Phòng ${roomNo} (${roomCode})`;
			option.disabled = isTakenInForm || isTakenByOther;
			if (roomCode === selectedRoom) {
				option.selected = true;
			}
			roomSelect.appendChild(option);
		}

		if (selectedRoom && roomSelect.value !== selectedRoom) {
			roomSelect.value = "";
		}
	}

	function refreshAllRows() {
		rowStates.forEach(function (state) {
			buildRoomOptions(state, state.roomSelect.value);
		});
	}

	scheduleRows.forEach(function (row) {
		const facilitySelect = row.querySelector(".js-facility-select");
		const roomSelect = row.querySelector(".js-room-select");
		const dayIndex = parseInt(row.getAttribute("data-schedule-row"), 10);
		if (!facilitySelect || !roomSelect) {
			return;
		}

		const currentRoom = normalizeRoomCode(facilitySelect.dataset.currentRoom || "");
		const roomMatch = currentRoom.match(/^([A-Z])[0-9]{2}$/);
		if (roomMatch && !facilitySelect.value) {
			facilitySelect.value = roomMatch[1];
		}

		rowStates.push({
			dayIndex: Number.isNaN(dayIndex) ? 0 : dayIndex,
			facilitySelect: facilitySelect,
			roomSelect: roomSelect,
			shiftInputs: {
				morning: row.querySelector('input[name*="[morning]"]'),
				afternoon: row.querySelector('input[name*="[afternoon]"]'),
				evening: row.querySelector('input[name*="[evening]"]'),
			},
		});

		if (currentRoom) {
			roomSelect.value = currentRoom;
		}
	});

	refreshAllRows();

	rowStates.forEach(function (state) {
		state.facilitySelect.addEventListener("change", function () {
			state.roomSelect.value = "";
			refreshAllRows();
		});

		state.roomSelect.addEventListener("change", function () {
			refreshAllRows();
		});

		Object.keys(state.shiftInputs).forEach(function (shiftKey) {
			const shiftInput = state.shiftInputs[shiftKey];
			if (!shiftInput) {
				return;
			}
			shiftInput.addEventListener("change", function () {
				refreshAllRows();
			});
		});
	});

	if (form) {
		form.addEventListener("submit", function (event) {
			const roomMap = {};
			let duplicateRoom = "";
			let blockedByOtherRoom = "";

			rowStates.forEach(function (state) {
				const roomCode = normalizeRoomCode(state.roomSelect.value);
				if (!roomCode) {
					return;
				}

				if (roomMap[roomCode]) {
					duplicateRoom = roomCode;
					return;
				}
				roomMap[roomCode] = 1;

				if (blockedByOtherRoom) {
					return;
				}

				const blockedByOther = getBlockedByOtherSet(state);
				if (blockedByOther.has(roomCode)) {
					blockedByOtherRoom = roomCode;
				}
			});

			if (duplicateRoom) {
				event.preventDefault();
				alert("Phòng " + duplicateRoom + " đã được chọn ở dòng khác. Vui lòng chọn phòng khác.");
				return;
			}

			if (blockedByOtherRoom) {
				event.preventDefault();
				alert("Phong " + blockedByOtherRoom + " da duoc chon boi bac si khac. Vui long chon phong khac.");
			}
		});
	}
});
