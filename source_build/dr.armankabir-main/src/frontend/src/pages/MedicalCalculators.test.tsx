// @vitest-environment jsdom

import { LanguageProvider } from "@/i18n/LanguageProvider";
import LanguageSelector from "@/i18n/LanguageSelector";
import {
	cleanup,
	fireEvent,
	render,
	screen,
	waitFor,
	within,
} from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import MedicalCalculatorsPage from "./MedicalCalculators";

function renderDirectory() {
	return render(
		<LanguageProvider>
			<>
				<LanguageSelector />
				<MedicalCalculatorsPage />
			</>
		</LanguageProvider>,
	);
}

beforeEach(() => {
	window.localStorage.clear();
});

afterEach(() => {
	cleanup();
});

describe("medical calculator directory", () => {
	it("filters calculator cards by category and search text", () => {
		renderDirectory();
		fireEvent.click(
			screen.getByRole("button", { name: "Clinical Calculators" }),
		);
		expect(screen.getByRole("heading", { name: "CURB-65" })).toBeTruthy();
		expect(
			screen.queryByRole("heading", { name: "BMI and Healthy Weight" }),
		).toBeNull();

		fireEvent.change(
			screen.getByRole("searchbox", { name: "Search calculator" }),
			{
				target: { value: "qSOFA" },
			},
		);
		expect(screen.getByRole("heading", { name: "qSOFA" })).toBeTruthy();
		expect(screen.queryByRole("heading", { name: "CURB-65" })).toBeNull();
	});

	it("calculates BMI locally without saving calculator inputs", async () => {
		renderDirectory();
		fireEvent.click(
			screen.getAllByRole("button", { name: "Open calculator" })[0],
		);
		const dialog = await screen.findByRole("dialog");
		const inputs = within(dialog).getAllByRole("spinbutton");
		fireEvent.change(inputs[0], {
			target: { value: "70" },
		});
		fireEvent.change(inputs[1], {
			target: { value: "175" },
		});
		fireEvent.change(inputs[2], {
			target: { value: "30" },
		});
		fireEvent.click(within(dialog).getByRole("button", { name: "Calculate" }));

		expect(await screen.findByText("22.9")).toBeTruthy();
		await waitFor(() => {
			expect(Object.keys(window.localStorage)).toHaveLength(0);
		});
	});

	it("switches the directory between English and Bangla", async () => {
		renderDirectory();
		fireEvent.click(screen.getByRole("button", { name: "বাংলা" }));
		expect(
			await screen.findByRole("heading", { name: "মেডিকেল ক্যালকুলেটর" }),
		).toBeTruthy();
		expect(
			screen.getByRole("button", { name: "রোগী-ব্যবহারের ক্যালকুলেটর" }),
		).toBeTruthy();

		fireEvent.click(screen.getByRole("button", { name: "English" }));
		expect(
			await screen.findByRole("heading", { name: "Medical Calculators" }),
		).toBeTruthy();
	});

	it("includes responsive breakpoints for narrow and wide layouts", () => {
		const { container } = renderDirectory();
		const directory = container.querySelector(
			'[aria-label="Medical calculator directory"]',
		);
		expect(directory?.classList.contains("grid-cols-1")).toBe(true);
		expect(directory?.classList.contains("sm:grid-cols-2")).toBe(true);
		expect(directory?.classList.contains("xl:grid-cols-3")).toBe(true);
		expect(directory?.classList.contains("gap-4")).toBe(true);
	});
});
