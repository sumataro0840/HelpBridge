import SwiftUI

struct RootView: View {
    @EnvironmentObject private var authStore: AuthStore

    var body: some View {
        Group {
            if authStore.isAuthenticated {
                HelpRequestListView()
            } else if authStore.isLoading {
                ProgressView()
            } else {
                LoginView()
            }
        }
        .task {
            await authStore.restoreSession()
        }
    }
}
