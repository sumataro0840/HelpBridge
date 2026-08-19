import SwiftUI

struct CreateHelpRequestView: View {
    @EnvironmentObject private var authStore: AuthStore
    @Environment(\.dismiss) private var dismiss

    var onCreated: (HelpRequest) -> Void

    @State private var title = ""
    @State private var description = ""
    @State private var location = ""
    @State private var preferredDatetime = Date().addingTimeInterval(86400)
    @State private var reward = 3000
    @State private var language = "English"
    @State private var isSaving = false
    @State private var errorMessage: String?

    var body: some View {
        NavigationStack {
            Form {
                Section("Request") {
                    TextField("Title", text: $title)
                    TextField("Description", text: $description, axis: .vertical)
                        .lineLimit(4...8)
                    TextField("Location", text: $location)
                    DatePicker("Preferred Time", selection: $preferredDatetime, displayedComponents: [.date, .hourAndMinute])
                }

                Section("Conditions") {
                    Stepper("Reward: ¥\(reward)", value: $reward, in: 0...1_000_000, step: 500)
                    TextField("Language", text: $language)
                }

                if let errorMessage {
                    Section {
                        Text(errorMessage)
                            .foregroundStyle(.red)
                    }
                }
            }
            .navigationTitle("New Request")
            .navigationBarTitleDisplayMode(.inline)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") {
                        dismiss()
                    }
                }

                ToolbarItem(placement: .confirmationAction) {
                    Button("Save") {
                        Task {
                            await save()
                        }
                    }
                    .disabled(isSaving || title.isEmpty || description.isEmpty || location.isEmpty || language.isEmpty)
                }
            }
            .overlay {
                if isSaving {
                    ProgressView()
                }
            }
        }
    }

    @MainActor
    private func save() async {
        isSaving = true
        errorMessage = nil
        defer { isSaving = false }

        let draft = HelpRequestDraft(
            title: title,
            description: description,
            location: location,
            preferredDatetime: preferredDatetime,
            reward: reward,
            language: language
        )

        do {
            let created = try await authStore.client.createHelpRequest(draft)
            onCreated(created)
            dismiss()
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}
