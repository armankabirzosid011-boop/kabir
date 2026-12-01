// @vitest-environment jsdom

import {
	cleanup,
	fireEvent,
	render,
	screen,
	within,
} from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import FloatingMedicalCalculator from "./FloatingMedicalCalculator";

afterEach(cleanup);

describe("floating medical calculator", () => {
	it("opens with the age calculator and clears stale results when the date changes", () => {
		render(<FloatingMedicalCalculator />);
		const launcher = screen.getByRole("button", { name: "Medical Calculator" });
		expect(launcher.classList.contains("fixed")).toBe(true);
		expect(launcher.classList.contains("bottom-20")).toBe(true);
		expect(launcher.classList.contains("md:bottom-6")).toBe(true);
		fireEvent.click(launcher);

		const dialog = screen.getByRole("dialog");
		expect(
			within(dialog).getByRole("heading", { name: "Medical Calculator" }),
		).toBeTruthy();
		expect(
			within(dialog).getByRole("heading", { name: "Age Calculator" }),
		).toBeTruthy();

		const dateOfBirth = within(dialog).getByLabelText("Date of Birth");
		fireEvent.change(dateOfBirth, { target: { value: "2000-01-01" } });
		fireEvent.click(within(dialog).getByRole("button", { name: "Calculate" }));
		expect(
			within(dialog).getByLabelText("Calculation result").textContent,
		).toMatch(/^ResultAge: \d+ years, \d+ months, \d+ days\./);

		fireEvent.change(dateOfBirth, { target: { value: "2020-01-01" } });
		expect(within(dialog).queryByLabelText("Calculation result")).toBeNull();
	});

	it("searches only functional calculators and runs an existing calculator", () => {
		render(<FloatingMedicalCalculator />);
		fireEvent.click(screen.getByRole("button", { name: "Medical Calculator" }));
		const dialog = screen.getByRole("dialog");
		const search = within(dialog).getByRole("searchbox", {
			name: "Search calculators",
		});
		fireEvent.change(search, { target: { value: "blood pressure" } });
		fireEvent.click(
			within(dialog).getByRole("button", { name: "Blood Pressure" }),
		);

		fireEvent.change(within(dialog).getByLabelText(/Systolic pressure/), {
			target: { value: "120" },
		});
		fireEvent.change(within(dialog).getByLabelText(/Diastolic pressure/), {
			target: { value: "80" },
		});
		fireEvent.click(within(dialog).getByRole("button", { name: "Calculate" }));
		expect(
			within(dialog).getByLabelText("Calculation result").textContent,
		).toContain("Stage 1 hypertension range");

		fireEvent.change(search, { target: { value: "Wells Score" } });
		expect(
			within(dialog).queryByRole("button", { name: "Wells Score" }),
		).toBeNull();
		expect(
			within(dialog).getByText("No calculators match your search."),
		).toBeTruthy();
	});
});
