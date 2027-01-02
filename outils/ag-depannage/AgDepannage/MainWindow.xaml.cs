using System.Windows;
using AgDepannage.ViewModels;

namespace AgDepannage;

public partial class MainWindow : Window
{
    private readonly MainViewModel _vm = new();

    public MainWindow()
    {
        InitializeComponent();
        _vm.ConfirmHandler = msg => MessageBox.Show(msg, "AG-Dépannage", MessageBoxButton.YesNo, MessageBoxImage.Warning) == MessageBoxResult.Yes;
        DataContext = _vm;
    }

    private void Pwd_Changed(object sender, RoutedEventArgs e)
    {
        if (sender is System.Windows.Controls.PasswordBox pb) _vm.Password = pb.Password;
    }

    private void CopyLog_Click(object sender, RoutedEventArgs e)
    {
        try { Clipboard.SetText(_vm.DumpLog()); } catch { /* ignore */ }
    }
}
